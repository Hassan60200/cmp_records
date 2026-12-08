<?php

namespace App\Booking\Application\Service;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Application\Port\RefundRequest;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Policy\DepositRefundPolicy;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Règle l'acompte d'une réservation qu'on annule (appelé par les cas d'usage d'annulation, **après** la transition
 * du domaine qui valide l'annulation, et **avant** l'enregistrement de la réservation) :
 * - acompte encaissé : remboursé ou conservé selon DepositRefundPolicy (studio : toujours remboursé ; client :
 *   remboursé à 48 h ou plus du début, conservé sinon). Un échec du remboursement chez le prestataire lève
 *   PaymentGatewayException : l'annulation n'est pas enregistrée (503, à retenter), jamais d'annulation
 *   « remboursée » sans remboursement. Le prestataire reçoit une clé d'idempotence : pas de double remboursement.
 * - acompte en attente : la session de paiement est fermée et le paiement passe EXPIRED. Un échec chez le
 *   prestataire est seulement journalisé (l'annulation reste possible) : un paiement qui arriverait quand même
 *   serait remboursé à réception (paiement tardif, ConfirmDepositPaymentHandler).
 */
final class DepositSettlement
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly PaymentGatewayInterface $gateway,
        private readonly DepositRefundPolicy $refundPolicy,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param \DateTimeImmutable $now heure courante du studio
     *
     * @throws PaymentGatewayException si le remboursement d'un acompte encaissé échoue
     */
    public function settle(Booking $booking, CancelledBy $cancelledBy, \DateTimeImmutable $now): DepositOutcome
    {
        $payment = $this->payments->findByBookingId($booking->getId());
        if (null === $payment) {
            return DepositOutcome::NONE;
        }

        if ($payment->isPending()) {
            $sessionId = $payment->getCheckoutSessionId();
            if (null !== $sessionId) {
                try {
                    if (!$this->gateway->expireCheckoutSession($sessionId)->isExpired()) {
                        // Déjà payée : le paiement reste en attente ; le webhook (ou, à défaut, le filet de sécurité
                        // ExpireOverduePaymentsHandler) le marquera payé puis le remboursera, la réservation étant annulée
                        $this->logger->warning('Checkout session of booking #{number} already paid while cancelling: refund on webhook.', [
                            'number' => $booking->getNumber(),
                            'payment' => (string) $payment->getId(),
                        ]);

                        return DepositOutcome::VOIDED;
                    }
                } catch (PaymentGatewayException $e) {
                    $this->logger->error('Failed to expire checkout session of booking #{number}: {message}', [
                        'number' => $booking->getNumber(),
                        'payment' => (string) $payment->getId(),
                        'message' => $e->getMessage(),
                    ]);
                }
            }
            $payment->expire($now);
            $this->payments->save($payment);

            return DepositOutcome::VOIDED;
        }

        if (!$payment->isPaid()) {
            return DepositOutcome::NONE;
        }

        if (!$this->refundPolicy->shouldRefund($booking, $cancelledBy, $now)) {
            return DepositOutcome::KEPT;
        }

        $refundId = $this->gateway->refund(new RefundRequest(
            $payment->getId(),
            $booking->getId(),
            $payment->getProviderPaymentId(),
            $payment->getCheckoutSessionId(),
            $payment->getAmount()->cents(),
        ));
        $payment->markRefunded($refundId, $now);
        $this->payments->save($payment);

        return DepositOutcome::REFUNDED;
    }
}
