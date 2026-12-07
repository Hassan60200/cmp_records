<?php

namespace App\Booking\Application\ReadModel;

/**
 * Disponibilités du studio sur une période : semaine type, horaires jour par jour et fermetures qui
 * chevauchent la période. Les créneaux déjà réservés restent fournis par ListBusySlots.
 */
final class StudioAvailabilityView
{
    /**
     * @param list<OpeningDayView>      $openingHours lundi d'abord
     * @param list<DayAvailabilityView> $days         un par jour de la période
     * @param list<StudioClosureView>   $closures     triées par début
     */
    public function __construct(
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        public readonly array $openingHours,
        public readonly array $days,
        public readonly array $closures,
    ) {}
}
