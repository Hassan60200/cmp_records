<?php

namespace App\Booking\Application\Query\ListUserBookings;

use App\Shared\Domain\ValueObject\UserId;

final class ListUserBookingsQuery
{
    public function __construct(
        public readonly UserId $userId,
    ) {}
}
