<?php

namespace App\Booking\Application\Command\DeleteBooking;

use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Suppression d'une réservation. Réservée aux admins : le contrôle d'accès est fait dans l'Infrastructure.
 */
final class DeleteBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
    ) {}

    public function __invoke(DeleteBookingCommand $command): void
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        $this->repository->remove($booking);
    }
}
