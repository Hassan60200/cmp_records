<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Réservations dont la séance commence dans le mois $month ("YYYY-MM", heure locale du studio), et leurs acomptes.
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
        /** Réservations annulées faute de paiement de l'acompte (jamais payées) : exclues de $cancelled. */
        public readonly int $unpaidExpired = 0,
        /** Acomptes encaissés (payés, y compris ceux remboursés depuis), en centimes TTC. */
        public readonly int $depositsCollectedCents = 0,
        /** Acomptes remboursés, en centimes TTC. */
        public readonly int $depositsRefundedCents = 0,
    ) {}
}
