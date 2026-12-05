<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Réservations confirmées d'un service sur la période.
 */
final class ServiceFigures
{
    public function __construct(
        /** Valeur de ServiceType : recording, mixing, production. */
        public readonly string $service,
        public readonly int $confirmed,
        public readonly int $confirmedMinutes,
    ) {}
}
