<?php

namespace App\Booking\Application\Command\CancelBookingByCustomer;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Service\DepositOutcome;
use App\Booking\Application\Service\DepositSettlement;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\BookingNotOwnedException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Annulation d'une réservation par son client (POST /api/bookings/{id}/cancel) : seulement la sienne,
 * et au plus tard 48 h avant le début de la séance. Le créneau redevient libre ; le client reçoit
 * un e-mail de confirmation de l'annulation (un échec d'envoi ne fait pas échouer l'annulation).
 *
 * Acompte (DepositSettlement) : remboursé (annulation à 48 h ou plus du début, seule possible ici), fermé s'il
 * n'était pas encore payé. L'e-mail mentionne le remboursement.
 */
final class CancelBookingByCustomerHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly DepositSettlement $deposits,
    ) {}

    /**
     * @throws BookingNotFoundException si la réservation n'existe pas
     * @throws BookingNotOwnedException si elle appartient à un autre client
     * @throws BookingAlreadyCancelledException si elle est déjà annulée
     * @throws CancellationDeadlinePassedException à moins de 48 h du début de la séance
     * @throws PaymentGatewayException si le remboursement de l'acompte échoue (annulation non enregistrée)
     */
    public function __invoke(CancelBookingByCustomerCommand $command): DepositOutcome
    {
        $booking = $this->repository->findById($command->bookingId)
            ?? throw new BookingNotFoundException();

        if (!$booking->belongsTo($command->customerId)) {
            throw new BookingNotOwnedException();
        }

        $booking->cancelByCustomer($command->now);
        $deposit = $this->deposits->settle($booking, CancelledBy::CUSTOMER, $command->now);
        $this->repository->save($booking);

        $this->notifier->bookingCancellationConfirmed($booking);

        return $deposit;
    }
}
