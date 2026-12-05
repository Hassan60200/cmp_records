<?php

namespace App\Booking\Application\Command\CancelBookingByCustomer;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\BookingNotOwnedException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Annulation d'une réservation par son client (POST /api/bookings/{id}/cancel) : seulement la sienne,
 * et au plus tard 48 h avant le début de la séance. Le créneau redevient libre ; le client reçoit
 * un e-mail de confirmation de l'annulation (un échec d'envoi ne fait pas échouer l'annulation).
 */
final class CancelBookingByCustomerHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation n'existe pas
     * @throws BookingNotOwnedException si elle appartient à un autre client
     * @throws BookingAlreadyCancelledException si elle est déjà annulée
     * @throws CancellationDeadlinePassedException à moins de 48 h du début de la séance
     */
    public function __invoke(CancelBookingByCustomerCommand $command): void
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        if (!$booking->belongsTo($command->customerId)) {
            throw new BookingNotOwnedException();
        }

        $booking->cancelByCustomer($command->now);
        $this->repository->save($booking);

        $this->notifier->bookingCancellationConfirmed($booking);
    }
}
