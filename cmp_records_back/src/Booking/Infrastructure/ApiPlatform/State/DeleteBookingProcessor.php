<?php

namespace App\Booking\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Booking\Application\Command\DeleteBooking\DeleteBookingCommand;
use App\Booking\Application\Command\DeleteBooking\DeleteBookingHandler;
use App\Booking\Infrastructure\ApiPlatform\Resource\BookingResource;
use Symfony\Component\Uid\Uuid;

/**
 * @implements ProcessorInterface<BookingResource, null>
 */
final class DeleteBookingProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DeleteBookingHandler $deleteBooking,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        \assert($data instanceof BookingResource);

        ($this->deleteBooking)(new DeleteBookingCommand(Uuid::fromString($data->uuid)));

        return null;
    }
}
