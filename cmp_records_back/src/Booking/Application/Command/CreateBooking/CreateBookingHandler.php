<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Application\Port\BookingNotifierInterface;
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
    ) {}

    /**
     * @throws InvalidBookingException si le créneau est invalide ou passé
     * @throws SlotAlreadyTakenException si le créneau chevauche une réservation existante
     */
    public function __invoke(CreateBookingCommand $command): BookingCreated
    {
        $slot = TimeSlot::create($command->startAt, $command->endAt);

        $booking = Booking::create(
            userId: $command->userId,
            slot: $slot,
            service: $command->service,
        );

        // Limite connue : deux requêtes simultanées sur le même créneau peuvent toutes deux passer
        // ce contrôle (pas de verrou) ; à traiter avec un verrou en base.
        if ($this->repository->isSlotTaken($slot)) {
            throw new SlotAlreadyTakenException();
        }

        $this->repository->save($booking);

        $this->notifier->bookingConfirmed($booking);

        return new BookingCreated($booking->getId(), (int) $booking->getNumber());
    }
}
