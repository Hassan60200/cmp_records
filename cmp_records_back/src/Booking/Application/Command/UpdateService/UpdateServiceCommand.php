<?php

namespace App\Booking\Application\Command\UpdateService;

/**
 * Modification partielle : un champ null n'est pas modifié. Le prix horaire peut valoir null (sans tarif) :
 * $hourlyPriceProvided indique s'il fait partie de la modification.
 */
final class UpdateServiceCommand
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly bool $hourlyPriceProvided = false,
        public readonly ?int $hourlyPriceCents = null,
        public readonly ?int $minDurationMinutes = null,
        public readonly ?bool $active = null,
        public readonly ?int $displayOrder = null,
        /** Slug envoyé par le client : accepté seulement s'il est identique (le slug ne change jamais). */
        public readonly ?string $slug = null,
        /** "#RRGGBB" (casse indifférente, enregistrée en majuscules). */
        public readonly ?string $color = null,
    ) {}
}
