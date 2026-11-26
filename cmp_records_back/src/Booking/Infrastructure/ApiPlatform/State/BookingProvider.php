<?php

namespace App\Booking\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Booking\Application\Query\GetBooking\GetBookingHandler;
use App\Booking\Application\Query\GetBooking\GetBookingQuery;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsHandler;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsQuery;
use App\Booking\Infrastructure\ApiPlatform\Resource\BookingResource;

/**
 * @implements ProviderInterface<BookingResource>
 */
final class BookingProvider implements ProviderInterface
{
    public function __construct(
        private readonly GetBookingHandler $getBooking,
        private readonly ListAllBookingsHandler $listAllBookings,
    ) {}

    /**
     * @return BookingResource|list<BookingResource>|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(BookingResource::fromView(...), ($this->listAllBookings)(new ListAllBookingsQuery()));
        }

        $number = filter_var($uriVariables['id'] ?? null, \FILTER_VALIDATE_INT);
        if (false === $number) {
            return null;
        }

        $view = ($this->getBooking)(new GetBookingQuery($number));

        return null === $view ? null : BookingResource::fromView($view);
    }
}
