<?php

namespace App\Booking\Application\Command\CancelBookingsOfDeletedAccount;

use App\Shared\Domain\ValueObject\UserId;

final class CancelBookingsOfDeletedAccountCommand
{
    public function __construct(
        public readonly UserId $customerId,
        /** Heure courante du studio (StudioClock, Europe/Paris). */
        public readonly \DateTimeImmutable $now,
    ) {}
}
