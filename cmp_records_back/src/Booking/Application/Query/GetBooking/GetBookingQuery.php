<?php

namespace App\Booking\Application\Query\GetBooking;

final class GetBookingQuery
{
    public function __construct(
        public readonly int $number,
    ) {}
}
