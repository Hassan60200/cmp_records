<?php

namespace App\Reporting\Application\ReadModel;

use App\Reporting\Domain\ValueObject\StatsPeriod;

/**
 * Résultat de GetDashboardStats.
 */
final class DashboardStats
{
    /**
     * @param list<array{month: string, confirmed: int, cancelled: int, newCustomers: int, confirmedMinutes: int, revenueCents: int, unpriced: int, depositsCollectedCents: int, depositsRefundedCents: int}> $monthly
     *        tous les mois de la période, à 0 s'ils n'ont aucune donnée
     * @param list<ServiceFigures> $services services actifs (à 0 si besoin) et services inactifs ayant des réservations confirmées
     * @param list<UpcomingBooking> $upcoming
     * @param list<PopularSlot> $popularSlots
     */
    public function __construct(
        public readonly StatsPeriod $period,
        public readonly int $confirmed,
        public readonly int $cancelled,
        /** En attente d'acompte : comptées à part, exclues des autres chiffres. */
        public readonly int $pending,
        /** Annulées / (confirmées + annulées), en pourcentage arrondi à 0,1 ; 0 sans réservation. */
        public readonly float $cancellationRate,
        public readonly int $confirmedMinutes,
        public readonly int $newCustomers,
        public readonly int $unreadMessages,
        public readonly array $monthly,
        public readonly array $services,
        public readonly array $upcoming,
        public readonly array $popularSlots,
        /** Chiffre d'affaires : prix figés des réservations confirmées de la période, en centimes TTC. */
        public readonly int $revenueCents = 0,
        /** Réservations confirmées « sans tarif » (prix figé null), exclues du chiffre d'affaires. */
        public readonly int $unpriced = 0,
        /** Réservations annulées faute de paiement de l'acompte (jamais payées), exclues des annulées et du taux. */
        public readonly int $unpaidExpired = 0,
        /** Acomptes encaissés (y compris ceux remboursés depuis), en centimes TTC. */
        public readonly int $depositsCollectedCents = 0,
        /** Acomptes remboursés, en centimes TTC. */
        public readonly int $depositsRefundedCents = 0,
    ) {}
}
