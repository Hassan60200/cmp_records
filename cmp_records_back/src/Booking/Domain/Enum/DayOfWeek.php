<?php

namespace App\Booking\Domain\Enum;

/**
 * Jour de la semaine, numéroté selon ISO-8601 (1 = lundi … 7 = dimanche, comme le format PHP "N").
 */
enum DayOfWeek: int
{
    case MONDAY = 1;
    case TUESDAY = 2;
    case WEDNESDAY = 3;
    case THURSDAY = 4;
    case FRIDAY = 5;
    case SATURDAY = 6;
    case SUNDAY = 7;

    /**
     * Jour de la date, lu sur son heure murale (sans conversion de fuseau).
     */
    public static function ofDate(\DateTimeInterface $date): self
    {
        return self::from((int) $date->format('N'));
    }

    public function label(): string
    {
        return match ($this) {
            self::MONDAY => 'lundi',
            self::TUESDAY => 'mardi',
            self::WEDNESDAY => 'mercredi',
            self::THURSDAY => 'jeudi',
            self::FRIDAY => 'vendredi',
            self::SATURDAY => 'samedi',
            self::SUNDAY => 'dimanche',
        };
    }
}
