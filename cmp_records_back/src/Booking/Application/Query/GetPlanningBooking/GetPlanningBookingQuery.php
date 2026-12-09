<?php

namespace App\Booking\Application\Query\GetPlanningBooking;

final class GetPlanningBookingQuery
{
    public function __construct(
        /** Numéro de réservation. */
        public readonly int $number,
    ) {}
}
