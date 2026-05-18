<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

final class CreateBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
    ) {}

    public function __invoke(CreateBookingCommand $command): void
    {
        $slot = TimeSlot::create($command->startAt, $command->endAt);

        if ($this->repository->isSlotTaken($slot)) {
            throw new SlotAlreadyTakenException();
        }

        $booking = Booking::create(
            userId: $command->userId,
            slot: $slot,
            service: $command->service,
        );

        $this->repository->save($booking);
    }
}
