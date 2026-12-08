<?php

namespace App\User\Infrastructure\Integration;

use App\Booking\Application\Command\CancelBookingsOfDeletedAccount\CancelBookingsOfDeletedAccountCommand;
use App\Booking\Application\Command\CancelBookingsOfDeletedAccount\CancelBookingsOfDeletedAccountHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Port\CustomerBookingsInterface;

/**
 * Adaptateur sortant User → Booking : délègue au cas d'usage du contexte Booking (pas d'accès direct à ses tables
 * ni à son agrégat). Le couplage reste dans l'Infrastructure du contexte User, qui en est le consommateur ;
 * l'heure courante est celle du studio (« à venir » = séance pas encore commencée, heure de Paris).
 */
final class BookingContextCustomerBookings implements CustomerBookingsInterface
{
    public function __construct(
        private readonly CancelBookingsOfDeletedAccountHandler $cancelBookings,
        private readonly StudioClock $clock,
    ) {}

    public function cancelUpcomingBookingsOfDeletedAccount(UserId $customerId): int
    {
        return ($this->cancelBookings)(new CancelBookingsOfDeletedAccountCommand($customerId, $this->clock->now()));
    }
}
