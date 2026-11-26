<?php

namespace App\Booking\Application\Query\ListAllBookings;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BookingView;

final class ListAllBookingsHandler
{
    public function __construct(
        private readonly BookingReadModelInterface $readModel,
    ) {}

    /**
     * @return list<BookingView>
     */
    public function __invoke(ListAllBookingsQuery $query): array
    {
        return $this->readModel->findAllWithCustomer();
    }
}
