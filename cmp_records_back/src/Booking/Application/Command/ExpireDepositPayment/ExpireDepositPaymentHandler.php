<?php

namespace App\Booking\Application\Command\ExpireDepositPayment;

use App\Booking\Application\Command\ConfirmDepositPayment\PaymentEventOutcome;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;

/**
 * Délai de paiement dépassé : le paiement passe EXPIRED, la réservation en attente est annulée (créneau libéré)
 * et le client reçoit un e-mail.
 *
 * Idempotent : un paiement qui n'est plus PENDING (déjà expiré, ou payé entre-temps) n'est pas retraité.
 */
final class ExpireDepositPaymentHandler
{
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly BookingRepositoryInterface $bookings,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation du paiement a disparu
     */
    public function __invoke(ExpireDepositPaymentCommand $command): PaymentEventOutcome
    {
        $payment = $this->find($command);
        if (null === $payment) {
            return PaymentEventOutcome::UNKNOWN_PAYMENT;
        }
        if (!$payment->isPending()) {
            return PaymentEventOutcome::ALREADY_PROCESSED;
        }

        $booking = $this->bookings->findById($payment->getBookingId()) ?? throw new BookingNotFoundException();

        $payment->expire($command->now);
        $this->payments->save($payment);

        if (!$booking->isAwaitingPayment()) {
            // Réservation déjà annulée par ailleurs : rien d'autre à faire, pas d'e-mail
            return PaymentEventOutcome::ALREADY_PROCESSED;
        }

        $booking->expireUnpaid($command->now);
        $this->bookings->save($booking);
        $this->notifier->bookingPaymentExpired($booking);

        return PaymentEventOutcome::EXPIRED;
    }

    private function find(ExpireDepositPaymentCommand $command): ?Payment
    {
        $payment = null !== $command->paymentId ? $this->payments->findById($command->paymentId) : null;
        if (null === $payment && null !== $command->checkoutSessionId) {
            $payment = $this->payments->findByCheckoutSessionId($command->checkoutSessionId);
        }

        return $payment;
    }
}
