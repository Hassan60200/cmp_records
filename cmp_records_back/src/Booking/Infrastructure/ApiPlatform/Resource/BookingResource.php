<?php

namespace App\Booking\Infrastructure\ApiPlatform\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Infrastructure\ApiPlatform\State\BookingProvider;
use App\Booking\Infrastructure\ApiPlatform\State\DeleteBookingProcessor;

/**
 * Ressource API Platform « Booking » (remplace les attributs #[ApiResource] de l'ancienne entité) :
 * GET /api/bookings/{id}, GET /api/bookings, DELETE /api/bookings/{id}. {id} = numéro de réservation.
 *
 * Création : POST /api/bookings (BookingController::create).
 * Liste par client : GET /api/bookings/user/{userId}. Créneaux occupés : GET /api/booking/slots.
 * Catalogue : GET /api/booking/services.
 */
#[ApiResource(
    shortName: 'Booking',
    operations: [
        new Get(security: "is_granted('ROLE_ADMIN') or object.userId == user.getId()"),
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: DeleteBookingProcessor::class), // pas d'annulation client tant qu'aucune règle n'est définie
    ],
    provider: BookingProvider::class,
)]
final class BookingResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $uuid,
        public int $userId,
        public \DateTimeImmutable $startAt,
        public \DateTimeImmutable $endAt,
        public string $totalTime,
        public string $service,
        public \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $updatedAt,
    ) {}

    public static function fromView(BookingView $view): self
    {
        return new self(
            id: $view->number,
            uuid: $view->id->toRfc4122(),
            userId: $view->userId,
            startAt: $view->startAt,
            endAt: $view->endAt,
            totalTime: $view->totalTime,
            service: $view->service->value,
            createdAt: $view->createdAt,
            updatedAt: $view->updatedAt,
        );
    }
}
