<?php

namespace App\Booking\Application\Query\GetBooking;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BookingView;

final class GetBookingHandler
{
    public function __construct(
        private readonly BookingReadModelInterface $readModel,
    ) {}

    public function __invoke(GetBookingQuery $query): ?BookingView
    {
        return $this->readModel->findByNumber($query->number);
    }
}
