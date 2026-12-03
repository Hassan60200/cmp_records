<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

final class CreateBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly BookingSlotLockInterface $lock,
    ) {}

    /**
     * @throws InvalidBookingException si le créneau est invalide ou passé
     * @throws SlotAlreadyTakenException si le créneau chevauche une réservation existante
     * @throws BookingSlotLockUnavailableException si le verrou n'a pas été obtenu à temps
     */
    public function __invoke(CreateBookingCommand $command): BookingCreated
    {
        $slot = TimeSlot::create($command->startAt, $command->endAt);

        $booking = Booking::create(
            userId: $command->userId,
            slot: $slot,
            service: $command->service,
        );

        // Contrôle de chevauchement et insertion sous verrou : deux demandes simultanées sur le même créneau
        // sont traitées l'une après l'autre, la seconde voit la première et reçoit SlotAlreadyTakenException.
        $this->lock->synchronized(function () use ($slot, $booking): void {
            if ($this->repository->isSlotTaken($slot)) {
                throw new SlotAlreadyTakenException();
            }

            $this->repository->save($booking);
        });

        // Hors verrou : l'envoi de l'e-mail ne doit pas bloquer les autres réservations
        $this->notifier->bookingConfirmed($booking);

        return new BookingCreated($booking->getId(), (int) $booking->getNumber());
    }
}
