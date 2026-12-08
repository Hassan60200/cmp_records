<?php

namespace App\Booking\Application\Command\CancelBookingByAdmin;

use Symfony\Component\Uid\Uuid;

final class CancelBookingByAdminCommand
{
    public function __construct(
        public readonly Uuid $bookingId,
        public readonly \DateTimeImmutable $now,
    ) {}
}
