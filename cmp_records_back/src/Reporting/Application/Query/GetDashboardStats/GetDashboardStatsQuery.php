<?php

namespace App\Reporting\Application\Query\GetDashboardStats;

final class GetDashboardStatsQuery
{
    public function __construct(
        /** Premier jour de la période (inclus) ; null : défaut, voir StatsPeriod::resolve(). */
        public readonly ?\DateTimeImmutable $from,
        /** Dernier jour de la période (inclus jusqu'à 23:59:59) ; null : dernier jour du mois courant. */
        public readonly ?\DateTimeImmutable $to,
        /** Heure courante dans le fuseau du studio : période par défaut et « prochaines réservations ». */
        public readonly \DateTimeImmutable $now,
    ) {}
}
