<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Exception\InvalidOpeningHoursException;

/**
 * Semaine type du studio : exactement un OpeningDay par jour, du lundi au dimanche.
 */
final class WeeklyOpeningHours
{
    /**
     * @param array<int, OpeningDay> $days indexés par numéro de jour ISO, lundi d'abord
     */
    private function __construct(
        private readonly array $days,
    ) {}

    /**
     * @param iterable<OpeningDay> $days
     *
     * @throws InvalidOpeningHoursException s'il manque un jour ou qu'un jour est en double
     */
    public static function fromDays(iterable $days): self
    {
        $indexed = [];
        foreach ($days as $day) {
            $number = $day->getDay()->value;
            if (isset($indexed[$number])) {
                throw new InvalidOpeningHoursException(sprintf('Le %s est renseigné plusieurs fois.', $day->getDay()->label()));
            }
            $indexed[$number] = $day;
        }

        foreach (DayOfWeek::cases() as $day) {
            if (!isset($indexed[$day->value])) {
                throw new InvalidOpeningHoursException(sprintf('Les horaires du %s sont manquants : les 7 jours de la semaine sont attendus.', $day->label()));
            }
        }
        ksort($indexed);

        return new self($indexed);
    }

    /**
     * Semaine par défaut : tous les jours de 09:00 à 22:00.
     */
    public static function byDefault(): self
    {
        return self::fromDays(array_map(OpeningDay::byDefault(...), DayOfWeek::cases()));
    }

    public function forDay(DayOfWeek $day): OpeningDay
    {
        return $this->days[$day->value];
    }

    /**
     * Horaires du jour de la date (heure murale).
     */
    public function forDate(\DateTimeInterface $date): OpeningDay
    {
        return $this->forDay(DayOfWeek::ofDate($date));
    }

    /**
     * @return list<OpeningDay> du lundi au dimanche
     */
    public function all(): array
    {
        return array_values($this->days);
    }
}
