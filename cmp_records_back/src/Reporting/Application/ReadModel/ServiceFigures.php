<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Réservations confirmées d'un service sur la période.
 */
final class ServiceFigures
{
    public function __construct(
        /** Slug du service : recording, mixing, production… */
        public readonly string $service,
        /** Nom actuel du service. */
        public readonly string $name,
        /** Service encore proposé à la réservation. */
        public readonly bool $active,
        public readonly int $confirmed,
        public readonly int $confirmedMinutes,
        /** Somme des prix figés des réservations confirmées, en centimes TTC. */
        public readonly int $revenueCents = 0,
        /** Réservations confirmées sans prix figé. */
        public readonly int $unpriced = 0,
    ) {}
}
