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
        /** Chiffre d'affaires : somme des prix figés des séances confirmées, en centimes TTC. */
        public readonly int $revenueCents = 0,
        /** Séances confirmées sans prix figé (service sans tarif à la réservation), exclues du chiffre d'affaires. */
        public readonly int $unpriced = 0,
    ) {}
}
