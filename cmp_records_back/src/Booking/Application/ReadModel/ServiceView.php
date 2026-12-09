<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Entity\Service;
use Symfony\Component\Uid\Uuid;

/**
 * Service tel que lu par les requêtes (catalogue public et administration).
 */
final class ServiceView
{
    public function __construct(
        public readonly Uuid $id,
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description,
        /** Prix horaire TTC en centimes ; null = sans tarif (« à définir »), distinct de 0 (gratuit). */
        public readonly ?int $hourlyPriceCents,
        public readonly int $minDurationMinutes,
        public readonly bool $active,
        public readonly int $displayOrder,
        /** Couleur d'affichage "#RRGGBB" (majuscules). */
        public readonly string $color,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $updatedAt,
        /** Réservations rattachées, tous statuts confondus. */
        public readonly int $bookingsCount = 0,
    ) {}

    public static function fromEntity(Service $service, int $bookingsCount = 0): self
    {
        return new self(
            id: $service->getId(),
            slug: $service->getSlug()->toString(),
            name: $service->getName(),
            description: $service->getDescription(),
            hourlyPriceCents: $service->getHourlyPrice()?->cents(),
            minDurationMinutes: $service->getMinimumDuration()->minutes(),
            active: $service->isActive(),
            displayOrder: $service->getDisplayOrder(),
            color: $service->getColor()->toString(),
            createdAt: $service->getCreatedAt(),
            updatedAt: $service->getUpdatedAt(),
            bookingsCount: $bookingsCount,
        );
    }
}
