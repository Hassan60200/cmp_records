<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Réservations dont la séance commence dans le mois $month ("YYYY-MM", heure locale du studio).
 */
final class MonthlyBookingFigures
{
    public function __construct(
        public readonly string $month,
        public readonly int $confirmed,
        public readonly int $cancelled,
        public readonly int $pending,
        /** Durée cumulée des séances confirmées, en minutes. */
        public readonly int $confirmedMinutes,
    ) {}
}
