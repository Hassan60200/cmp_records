<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Enum\DayOfWeek;

/**
 * Horaires d'un jour de la semaine, tels qu'affichés (heures "HH:MM", 24:00 = minuit).
 */
final class OpeningDayView
{
    public function __construct(
        public readonly DayOfWeek $day,
        public readonly bool $open,
        public readonly string $opensAt,
        public readonly string $closesAt,
    ) {}

    public static function fromEntity(OpeningDay $day): self
    {
        return new self($day->getDay(), $day->isOpen(), $day->getOpensAt()->toString(), $day->getClosesAt()->toString());
    }
}
