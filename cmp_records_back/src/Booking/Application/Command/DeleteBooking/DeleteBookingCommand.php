<?php

namespace App\Booking\Application\Command\DeleteBooking;

use Symfony\Component\Uid\Uuid;

final class DeleteBookingCommand
{
    public function __construct(
        public readonly Uuid $bookingId,
    ) {}
}
