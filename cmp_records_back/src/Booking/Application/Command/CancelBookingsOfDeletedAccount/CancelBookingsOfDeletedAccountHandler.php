<?php

namespace App\Booking\Application\Command\CancelBookingsOfDeletedAccount;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Service\DepositSettlement;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;

/**
 * Suppression du compte d'un client (appelé par le cas d'usage DeleteOwnAccount du contexte User) : toutes ses
 * réservations non annulées dont la séance n'a pas commencé sont annulées (Booking::cancelBecauseAccountDeleted,
 * sans délai de 48 h) et leur créneau redevient libre. Les séances commencées ou passées restent intactes.
 *
 * Chaque annulation est confirmée par e-mail au client. L'appelant doit donc invoquer ce cas d'usage **avant**
 * d'effacer l'adresse du compte. Rejouable : une réservation déjà annulée est ignorée (pas de second e-mail).
 *
 * Acompte : annulation à l'initiative du client, donc remboursé à 48 h ou plus du début, **conservé** à moins de
 * 48 h ; fermé s'il n'était pas encore payé (DepositSettlement). Un remboursement en échec interrompt la suppression
 * (PaymentGatewayException, rejouable : les réservations déjà annulées et remboursées sont ignorées).
 *
 * @return int nombre de réservations annulées
 */
final class CancelBookingsOfDeletedAccountHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly DepositSettlement $deposits,
    ) {}

    public function __invoke(CancelBookingsOfDeletedAccountCommand $command): int
    {
        $cancelled = [];
        foreach ($this->repository->findByUser($command->customerId) as $booking) {
            if ($booking->isCancelled() || !$booking->isUpcoming($command->now)) {
                continue;
            }

            $booking->cancelBecauseAccountDeleted($command->now);
            $this->deposits->settle($booking, CancelledBy::CUSTOMER, $command->now);
            $this->repository->save($booking);
            $cancelled[] = $booking;
        }

        // Après l'enregistrement de toutes les annulations : un e-mail qui ne part pas n'empêche pas les suivantes
        foreach ($cancelled as $booking) {
            $this->notifier->bookingCancelledAfterAccountDeletion($booking);
        }

        return \count($cancelled);
    }
}
