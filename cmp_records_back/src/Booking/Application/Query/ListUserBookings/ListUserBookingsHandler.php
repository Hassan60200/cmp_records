<?php

namespace App\Booking\Application\Query\ListUserBookings;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Domain\Exception\CustomerNotFoundException;

final class ListUserBookingsHandler
{
    public function __construct(
        private readonly BookingReadModelInterface $readModel,
    ) {}

    /**
     * @return list<BookingView>
     *
     * @throws CustomerNotFoundException
     */
    public function __invoke(ListUserBookingsQuery $query): array
    {
        if (!$this->readModel->customerExists($query->userId)) {
            throw new CustomerNotFoundException();
        }

        return $this->readModel->findByCustomer($query->userId);
    }
}
