<?php

namespace App\Booking\Application\Query\GetAdminPlanning;

final class GetAdminPlanningQuery
{
    public function __construct(
        /** Premier jour (null : lundi de la semaine courante, ou `to` - 6 jours). */
        public readonly ?\DateTimeImmutable $from,
        /** Dernier jour inclus (null : `from` + 6 jours). */
        public readonly ?\DateTimeImmutable $to,
        /** Aujourd'hui dans le fuseau du studio. */
        public readonly \DateTimeImmutable $today,
    ) {}
}
