<?php

namespace App\Booking\Application\Command\ConfirmDepositPayment;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Application\Port\RefundRequest;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;

/**
 * Acompte payé : le paiement passe PAID et la réservation en attente devient CONFIRMED ; le client reçoit l'e-mail
 * de confirmation de réservation habituel.
 *
 * Idempotent : un paiement déjà PAID ou REFUNDED n'est pas retraité (livraisons multiples du même événement).
 * Paiement tardif (réservation déjà annulée, par expiration ou par le studio) : l'acompte est remboursé aussitôt
 * et le client prévenu ; le créneau n'est pas repris (il a pu être réservé par quelqu'un d'autre). Le prestataire
 * reçoit une clé d'idempotence : un événement rejoué ne rembourse pas deux fois.
 */
final class ConfirmDepositPaymentHandler
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly BookingRepositoryInterface $bookings,
        private readonly PaymentGatewayInterface $gateway,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation du paiement a disparu (incohérence : le prestataire retentera)
     * @throws PaymentGatewayException si le remboursement d'un paiement tardif échoue (le prestataire retentera)
     */
    public function __invoke(ConfirmDepositPaymentCommand $command): PaymentEventOutcome
    {
        $payment = $this->find($command);
        if (null === $payment) {
            return PaymentEventOutcome::UNKNOWN_PAYMENT;
        }
        if ($payment->isPaid() || $payment->isRefunded()) {
            return PaymentEventOutcome::ALREADY_PROCESSED;
        }

        $booking = $this->bookings->findById($payment->getBookingId()) ?? throw new BookingNotFoundException();

        if ($booking->isAwaitingPayment()) {
            $this->markPaid($payment, $command);
            $booking->confirmPayment($command->now);
            $this->payments->save($payment);
            $this->bookings->save($booking);
            $this->notifier->bookingConfirmed($booking);

            return PaymentEventOutcome::CONFIRMED;
        }

        // Réservation déjà annulée : on ne garde pas l'argent. Le prestataire est appelé AVANT toute modification
        // du paiement : en cas d'échec, rien n'a changé et l'événement rejoué retentera le remboursement.
        $refundId = $this->gateway->refund(new RefundRequest(
            $payment->getId(),
            $booking->getId(),
            $command->providerPaymentId,
            $command->checkoutSessionId,
            $payment->getAmount()->cents(),
        ));
        $this->markPaid($payment, $command);
        $payment->markRefunded($refundId, $command->now);
        $this->payments->save($payment);
        $this->notifier->latePaymentRefunded($booking);

        return PaymentEventOutcome::LATE_PAYMENT_REFUNDED;
    }

    private function markPaid(Payment $payment, ConfirmDepositPaymentCommand $command): void
    {
        if ($payment->isPending() && null === $payment->getCheckoutSessionId()) {
            // Session créée mais non rattachée (interruption juste après sa création)
            $payment->attachCheckoutSession($command->checkoutSessionId);
        }
        $payment->markPaid($command->providerPaymentId, $command->now);
    }

    private function find(ConfirmDepositPaymentCommand $command): ?Payment
    {
        $payment = null !== $command->paymentId ? $this->payments->findById($command->paymentId) : null;

        return $payment ?? $this->payments->findByCheckoutSessionId($command->checkoutSessionId);
    }
}
