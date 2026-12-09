<?php

namespace App\Booking\Application\Service;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

/**
 * Étapes communes à la réservation par le client (CreateBookingHandler) et à la saisie par le studio
 * (CreateBookingByAdminHandler) :
 * - assertBookable : horaires, fermetures et grille (BookableSlotPolicy), contrôlés **avant** le verrou ;
 * - reserve : contrôle du chevauchement et insertion sous le verrou nommé (deux demandes simultanées sur le même
 *   créneau sont traitées l'une après l'autre, la seconde reçoit SlotAlreadyTakenException). Une réservation en
 *   attente d'acompte bloque le créneau comme une réservation confirmée.
 */
final class BookingSlotReservation
{
    public function __construct(
        private readonly BookingRepositoryInterface $bookings,
        private readonly BookingSlotLockInterface $lock,
        private readonly OpeningHoursRepositoryInterface $openingHours,
        private readonly StudioClosureRepositoryInterface $closures,
        private readonly BookableSlotPolicy $policy,
        private readonly PaymentRepositoryInterface $payments,
    ) {}

    /**
     * @param bool $overrideOpeningHours dérogation du studio : jour fermé et horaires du jour ignorés (voir BookableSlotPolicy)
     *
     * @throws SlotNotBookableException hors grille, à cheval sur minuit, hors horaires (sauf dérogation) ou sur une fermeture
     */
    public function assertBookable(TimeSlot $slot, bool $overrideOpeningHours = false): void
    {
        $this->policy->assertBookable(
            $slot,
            $this->openingHours->get(),
            $this->closures->findOverlapping($slot->getStartAt(), $slot->getEndAt()),
            $overrideOpeningHours,
        );
    }

    /**
     * Enregistre la réservation (et son paiement d'acompte, le cas échéant) si le créneau est libre. Jamais de
     * dérogation possible sur le chevauchement : SlotAlreadyTakenException (levée sous le verrou, transaction annulée)
     * si le créneau chevauche une réservation non annulée.
     *
     * @throws BookingSlotLockUnavailableException si le verrou n'a pas été obtenu à temps
     */
    public function reserve(Booking $booking, ?Payment $payment = null): void
    {
        $this->lock->synchronized(function () use ($booking, $payment): void {
            if ($this->bookings->isSlotTaken($booking->getSlot())) {
                throw new SlotAlreadyTakenException();
            }

            $this->bookings->save($booking);
            if (null !== $payment) {
                $this->payments->save($payment);
            }
        });
    }
}
