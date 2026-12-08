<?php

namespace App\Booking\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Booking\Application\Query\GetBooking\GetBookingHandler;
use App\Booking\Application\Query\GetBooking\GetBookingQuery;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsHandler;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsQuery;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Infrastructure\ApiPlatform\Resource\BookingResource;
use App\Booking\Infrastructure\Clock\StudioClock;

/**
 * @implements ProviderInterface<BookingResource>
 */
final class BookingProvider implements ProviderInterface
{
    public function __construct(
        private readonly GetBookingHandler $getBooking,
        private readonly ListAllBookingsHandler $listAllBookings,
        private readonly StudioClock $clock,
    ) {}

    /**
     * @return BookingResource|list<BookingResource>|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $now = $this->clock->now();
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(
                static fn (BookingView $view): BookingResource => BookingResource::fromView($view, $now),
                ($this->listAllBookings)(new ListAllBookingsQuery()),
            );
        }

        $number = filter_var($uriVariables['id'] ?? null, \FILTER_VALIDATE_INT);
        if (false === $number) {
            return null;
        }

        $view = ($this->getBooking)(new GetBookingQuery($number));

        return null === $view ? null : BookingResource::fromView($view, $now);
    }
}
