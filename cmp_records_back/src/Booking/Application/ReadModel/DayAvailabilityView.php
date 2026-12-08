<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Enum\DayOfWeek;

/**
 * Horaires applicables à une date précise (semaine type appliquée à la date ; les fermetures exceptionnelles
 * sont listées à part dans StudioAvailabilityView).
 */
final class DayAvailabilityView
{
    public function __construct(
        public readonly \DateTimeImmutable $date,
        public readonly DayOfWeek $day,
        public readonly bool $open,
        public readonly string $opensAt,
        public readonly string $closesAt,
    ) {}
}
