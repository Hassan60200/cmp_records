<?php

namespace App\Booking\Application\Command\CancelBookingByAdmin;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Annulation d'une réservation par le studio (DELETE /api/bookings/{id}). Réservée aux admins : le contrôle
 * d'accès est fait dans l'Infrastructure. Annulation logique (statut CANCELLED), jamais de suppression.
 * Le client est prévenu par e-mail si la séance n'a pas encore commencé ; annuler une réservation passée
 * (nettoyage de l'historique) ne lui envoie rien.
 */
final class CancelBookingByAdminHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation n'existe pas
     * @throws BookingAlreadyCancelledException si elle est déjà annulée
     */
    public function __invoke(CancelBookingByAdminCommand $command): void
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        $wasUpcoming = !$booking->getSlot()->isPast($command->now);

        $booking->cancelByAdmin($command->now);
        $this->repository->save($booking);

        if ($wasUpcoming) {
            $this->notifier->bookingCancelled($booking);
        }
    }
}
