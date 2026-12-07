<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidAvailabilityPeriodException;

/**
 * Période de consultation des disponibilités : jours calendaires du studio, bornes incluses.
 * Défaut : d'aujourd'hui à la veille du même jour dans 3 mois ; 3 mois au plus (fin < début + 3 mois).
 */
final class AvailabilityPeriod
{
    public const MAX_MONTHS = 3;

    private function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
    ) {}

    /**
     * @param \DateTimeImmutable|null $from  premier jour (heure ignorée), défaut : $today
     * @param \DateTimeImmutable|null $to    dernier jour inclus (heure ignorée), défaut : $from + 3 mois - 1 jour
     * @param \DateTimeImmutable      $today date du jour dans le fuseau du studio
     *
     * @throws InvalidAvailabilityPeriodException si $from > $to ou si la période dépasse 3 mois
     */
    public static function create(?\DateTimeImmutable $from, ?\DateTimeImmutable $to, \DateTimeImmutable $today): self
    {
        $from = StudioWallClock::normalize($from ?? $today)->setTime(0, 0);
        $limit = $from->modify(sprintf('+%d months', self::MAX_MONTHS));
        $to = null === $to ? $limit->modify('-1 day') : StudioWallClock::normalize($to)->setTime(0, 0);

        if ($to < $from) {
            throw new InvalidAvailabilityPeriodException('La date de début doit précéder ou être égale à la date de fin.');
        }
        if ($to >= $limit) {
            throw new InvalidAvailabilityPeriodException(sprintf('La période demandée ne peut pas dépasser %d mois.', self::MAX_MONTHS));
        }

        return new self($from, $to);
    }

    /** Premier jour (00:00). */
    public function from(): \DateTimeImmutable { return $this->from; }

    /** Dernier jour inclus (00:00). */
    public function to(): \DateTimeImmutable { return $this->to; }

    /** Fin exclue : lendemain du dernier jour, 00:00. */
    public function endExclusive(): \DateTimeImmutable { return $this->to->modify('+1 day'); }

    /**
     * @return list<\DateTimeImmutable> chaque jour de la période, à 00:00
     */
    public function days(): array
    {
        $days = [];
        for ($day = $this->from; $day <= $this->to; $day = $day->modify('+1 day')) {
            $days[] = $day;
        }

        return $days;
    }
}
