<?php

namespace App\Booking\Application\Command\CancelBookingByAdmin;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Service\DepositOutcome;
use App\Booking\Application\Service\DepositSettlement;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Annulation d'une réservation par le studio (DELETE /api/bookings/{id}). Réservée aux admins : le contrôle
 * d'accès est fait dans l'Infrastructure. Annulation logique (statut CANCELLED), jamais de suppression.
 * Le client est prévenu par e-mail si la séance n'a pas encore commencé ; annuler une réservation passée
 * (nettoyage de l'historique) ne lui envoie rien.
 *
 * Acompte : toujours remboursé s'il a été encaissé, session fermée s'il était en attente (DepositSettlement).
 */
final class CancelBookingByAdminHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly DepositSettlement $deposits,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation n'existe pas
     * @throws BookingAlreadyCancelledException si elle est déjà annulée
     * @throws PaymentGatewayException si le remboursement de l'acompte échoue (annulation non enregistrée)
     */
    public function __invoke(CancelBookingByAdminCommand $command): DepositOutcome
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        $wasUpcoming = !$booking->getSlot()->isPast($command->now);

        $booking->cancelByAdmin($command->now);
        $deposit = $this->deposits->settle($booking, CancelledBy::STUDIO, $command->now);
        $this->repository->save($booking);

        if ($wasUpcoming) {
            $this->notifier->bookingCancelled($booking);
        }

        return $deposit;
    }
}
