<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Domain\Enum\ServiceType;
use App\Shared\Domain\ValueObject\UserId;

final class CreateBookingCommand
{
    public function __construct(
        public readonly UserId $userId,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly ServiceType $service,
    ) {}
}
