<?php

namespace App\Booking\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Booking\Application\Command\CancelBookingByAdmin\CancelBookingByAdminCommand;
use App\Booking\Application\Command\CancelBookingByAdmin\CancelBookingByAdminHandler;
use App\Booking\Infrastructure\ApiPlatform\Resource\BookingResource;
use App\Booking\Infrastructure\Clock\StudioClock;
use Symfony\Component\Uid\Uuid;

/**
 * DELETE /api/bookings/{id} (admin) : annulation logique par le studio (statut CANCELLED, la ligne reste),
 * 204 comme avant pour ne pas casser le front ; 409 si la réservation est déjà annulée.
 *
 * @implements ProcessorInterface<BookingResource, null>
 */
final class DeleteBookingProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly CancelBookingByAdminHandler $cancelBooking,
        private readonly StudioClock $clock,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        \assert($data instanceof BookingResource);

        ($this->cancelBooking)(new CancelBookingByAdminCommand(Uuid::fromString($data->uuid), $this->clock->now()));

        return null;
    }
}
