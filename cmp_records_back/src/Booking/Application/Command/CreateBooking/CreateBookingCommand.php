<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Domain\Enum\ServiceType;
use Symfony\Component\Uid\Uuid;

final class CreateBookingCommand
{
    public function __construct(
        public readonly Uuid $userId,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly ServiceType $service,
    ) {}
}
