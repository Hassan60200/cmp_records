<?php

namespace App\Booking\Application\ReadModel\Planning;

use App\Booking\Application\ReadModel\StudioClosureView;

final class PlanningView
{
    /**
     * @param list<PlanningBookingView> $bookings réservations qui chevauchent la période, tous statuts, par début
     * @param list<StudioClosureView>   $closures fermetures qui chevauchent la période, par début
     * @param list<PlanningDayView>     $days     chaque jour de la période, même vide
     */
    public function __construct(
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        public readonly array $bookings,
        public readonly array $closures,
        public readonly array $days,
        /** Récapitulatif de toute la période (somme des jours). */
        public readonly PlanningFigures $totals,
    ) {}
}
