<?php

namespace App\Booking\Domain\Policy;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\ValueObject\StudioWallClock;

/**
 * Sort de l'acompte encaissé quand une réservation est annulée :
 * - par le studio : toujours remboursé ;
 * - par le client (depuis son espace ou en supprimant son compte) : remboursé si l'annulation intervient
 *   48 h ou plus avant le début de la séance (Booking::CUSTOMER_CANCELLATION_NOTICE_HOURS), conservé sinon.
 *
 * Comparaison en heures murales du studio (StudioWallClock), comme le délai d'annulation du client.
 */
final class DepositRefundPolicy
{
    /**
     * @param \DateTimeImmutable $now heure courante du studio (Europe/Paris)
     */
    public function shouldRefund(Booking $booking, CancelledBy $cancelledBy, \DateTimeImmutable $now): bool
    {
        if (CancelledBy::STUDIO === $cancelledBy) {
            return true;
        }

        $deadline = StudioWallClock::normalize($booking->getSlot()->getStartAt())
            ->modify(sprintf('-%d hours', Booking::CUSTOMER_CANCELLATION_NOTICE_HOURS));

        return StudioWallClock::normalize($now) <= $deadline;
    }
}
