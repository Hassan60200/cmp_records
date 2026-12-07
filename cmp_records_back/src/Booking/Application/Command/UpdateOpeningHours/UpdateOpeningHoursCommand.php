<?php

namespace App\Booking\Application\Command\UpdateOpeningHours;

/**
 * Remplace la semaine type complète (les 7 jours sont attendus).
 */
final class UpdateOpeningHoursCommand
{
    /**
     * @param list<array{dayOfWeek: int, open: bool, opensAt: string, closesAt: string}> $days dayOfWeek ISO (1 = lundi)
     */
    public function __construct(
        public readonly array $days,
    ) {}
}
