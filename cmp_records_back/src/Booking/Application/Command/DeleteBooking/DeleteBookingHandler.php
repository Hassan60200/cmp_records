<?php

namespace App\Booking\Application\Command\DeleteBooking;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Annulation (suppression) d'une réservation. Réservée aux admins : le contrôle d'accès est fait dans l'Infrastructure.
 * Le client est prévenu par e-mail si la séance n'a pas encore commencé ; supprimer une réservation passée
 * (nettoyage de l'historique) ne lui envoie rien.
 */
final class DeleteBookingHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    public function __invoke(DeleteBookingCommand $command): void
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        $wasUpcoming = !$booking->getSlot()->isPast();

        $this->repository->remove($booking);

        if ($wasUpcoming) {
            $this->notifier->bookingCancelled($booking);
        }
    }
}
