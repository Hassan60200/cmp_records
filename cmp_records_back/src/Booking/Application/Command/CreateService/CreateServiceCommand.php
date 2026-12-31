<?php

namespace App\Booking\Application\Command\CreateService;

final class CreateServiceCommand
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly string $description,
        /** Centimes TTC ; null = sans tarif. */
        public readonly ?int $hourlyPriceCents,
        public readonly int $minDurationMinutes,
        /** null : après le dernier service. */
        public readonly ?int $displayOrder,
        public readonly bool $active,
        /** "#RRGGBB" (casse indifférente) ; null = couleur par défaut (HexColor::DEFAULT). */
        public readonly ?string $color = null,
    ) {}
}
