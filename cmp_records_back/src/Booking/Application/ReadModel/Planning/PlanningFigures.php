<?php

namespace App\Booking\Application\ReadModel\Planning;

use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\PaymentStatus;

/**
 * Récapitulatif d'un jour (ou de toute la période) du planning. Montants en centimes entiers.
 *
 * - confirmedBookings / pendingBookings / cancelledBookings : réservations par statut ;
 * - bookedMinutes : durée cumulée des séances **confirmées** ;
 * - depositsCollectedCents : acomptes encaissés en ligne (paiement paid **ou refunded** : encaissés un jour, même
 *   remboursés depuis ; même règle que les statistiques Reporting), quel que soit le statut de la réservation ;
 * - depositsRefundedCents : acomptes remboursés (refunded) ; depositsNetCents = encaissés - remboursés ;
 * - depositsAwaitingPaymentCents : acomptes en ligne en attente (paiement pending d'une réservation pending) ;
 * - depositsDueAtStudioCents : acomptes à régler au studio (saisies admin confirmées, voir PlanningDepositView) ;
 * - depositsOutstandingCents : acomptes restant à recevoir = en attente en ligne + à régler au studio.
 */
final class PlanningFigures
{
    public int $confirmedBookings = 0;
    public int $pendingBookings = 0;
    public int $cancelledBookings = 0;
    public int $bookedMinutes = 0;
    public int $depositsCollectedCents = 0;
    public int $depositsRefundedCents = 0;
    public int $depositsAwaitingPaymentCents = 0;
    public int $depositsDueAtStudioCents = 0;

    public function add(PlanningBookingView $booking): void
    {
        match ($booking->status) {
            BookingStatus::CONFIRMED => ++$this->confirmedBookings,
            BookingStatus::PENDING => ++$this->pendingBookings,
            BookingStatus::CANCELLED => ++$this->cancelledBookings,
        };
        if (BookingStatus::CONFIRMED === $booking->status) {
            $this->bookedMinutes += $booking->durationMinutes;
        }

        $deposit = $booking->deposit;
        if (null === $deposit) {
            return;
        }
        if ($deposit->is(PaymentStatus::PAID) || $deposit->is(PaymentStatus::REFUNDED)) {
            $this->depositsCollectedCents += $deposit->amountCents;
        }
        if ($deposit->is(PaymentStatus::REFUNDED)) {
            $this->depositsRefundedCents += $deposit->amountCents;
        }
        if ($deposit->is(PaymentStatus::PENDING) && BookingStatus::PENDING === $booking->status) {
            $this->depositsAwaitingPaymentCents += $deposit->amountCents;
        }
        if ($deposit->is(PlanningDepositView::DUE_AT_STUDIO) && BookingStatus::CONFIRMED === $booking->status) {
            $this->depositsDueAtStudioCents += $deposit->amountCents;
        }
    }

    public function depositsNetCents(): int
    {
        return $this->depositsCollectedCents - $this->depositsRefundedCents;
    }

    public function depositsOutstandingCents(): int
    {
        return $this->depositsAwaitingPaymentCents + $this->depositsDueAtStudioCents;
    }
}
