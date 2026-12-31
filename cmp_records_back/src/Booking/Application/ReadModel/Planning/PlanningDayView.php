<?php

namespace App\Booking\Application\ReadModel\Planning;

/**
 * Récapitulatif d'un jour du planning : réservations rattachées à leur jour de **début** de séance (heure de Paris).
 */
final class PlanningDayView
{
    public function __construct(
        /** Jour (00:00, heure murale du studio). */
        public readonly \DateTimeImmutable $date,
        public readonly PlanningFigures $figures,
    ) {}
}
