<?php

namespace App\Booking\Application\Command\ExpireOverduePayments;

use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentCommand;
use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentHandler;
use App\Booking\Application\Command\ConfirmDepositPayment\PaymentEventOutcome;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentCommand;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentHandler;
use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Filet de sécurité du webhook checkout.session.expired (passage planifié, voir BookingReminderSchedule) :
 * les paiements encore en attente dont l'échéance est dépassée depuis plus de GRACE_MINUTES sont expirés comme
 * si le webhook était arrivé (réservation annulée, créneau libéré, e-mail).
 *
 * La marge laisse d'abord au webhook le temps d'arriver. Avant d'annuler, la session est fermée chez le
 * prestataire : si elle a été **payée** (webhook de paiement perdu ou pas encore arrivé), le paiement est confirmé
 * ici comme par le webhook (ConfirmDepositPaymentHandler : réservation confirmée et e-mail, ou remboursement si la
 * réservation a été annulée entre-temps), sinon une réservation payée resterait en attente indéfiniment ; un
 * webhook arrivé ensuite est sans effet (idempotence). Session terminée mais pas encore réglée (moyen de paiement
 * différé) : laissée en attente. Prestataire injoignable : retentée au passage suivant.
 */
final class ExpireOverduePaymentsHandler
{
    public const GRACE_MINUTES = 5;

    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly BookingRepositoryInterface $bookings,
        private readonly PaymentGatewayInterface $gateway,
        private readonly ExpireDepositPaymentHandler $expirePayment,
        private readonly ConfirmDepositPaymentHandler $confirmPayment,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ExpireOverduePaymentsCommand $command): OverduePaymentsReport
    {
        $overdue = $this->payments->findPendingExpiredBefore($command->now->modify(sprintf('-%d minutes', self::GRACE_MINUTES)));
        $numbers = [];
        foreach ($overdue as $payment) {
            $numbers[] = (int) $this->bookings->findById($payment->getBookingId())?->getNumber();
        }

        if ($command->dryRun) {
            return new OverduePaymentsReport(\count($overdue), 0, 0, 0, true, $numbers);
        }

        $expired = $paidMeanwhile = $failed = 0;
        foreach ($overdue as $payment) {
            $sessionId = $payment->getCheckoutSessionId();
            if (null !== $sessionId) {
                try {
                    $closure = $this->gateway->expireCheckoutSession($sessionId);
                    if ($closure->isPaid()) {
                        // Webhook de paiement manqué : on confirme comme lui (ou on rembourse si la réservation est annulée)
                        $outcome = ($this->confirmPayment)(new ConfirmDepositPaymentCommand($payment->getId(), $sessionId, $closure->providerPaymentId, $command->now));
                        ++$paidMeanwhile;
                        $this->logger->warning('Overdue payment {payment} was paid at the provider without webhook: {outcome}.', [
                            'payment' => (string) $payment->getId(),
                            'outcome' => $outcome->value,
                        ]);

                        continue;
                    }
                    if (!$closure->isExpired()) {
                        $this->logger->info('Overdue payment {payment} is still processing at the provider: kept pending.', [
                            'payment' => (string) $payment->getId(),
                        ]);

                        continue;
                    }
                } catch (PaymentGatewayException|BookingNotFoundException $e) {
                    ++$failed;
                    $this->logger->error('Failed to expire checkout session of payment {payment}: {message}', [
                        'payment' => (string) $payment->getId(),
                        'message' => $e->getMessage(),
                    ]);

                    continue;
                }
            }

            $outcome = ($this->expirePayment)(new ExpireDepositPaymentCommand($payment->getId(), $sessionId, $command->now));
            if (PaymentEventOutcome::EXPIRED === $outcome) {
                ++$expired;
            }
        }

        return new OverduePaymentsReport(\count($overdue), $expired, $paidMeanwhile, $failed, false, $numbers);
    }
}
