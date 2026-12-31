<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidPlanningPeriodException;

/**
 * Période du planning admin : jours calendaires du studio (heure murale Europe/Paris), **bornes incluses**
 * (comme GET /admin/stats et GET /api/booking/availability), 62 jours au plus (deux mois de 31 jours).
 *
 * Défauts : semaine courante, du lundi au dimanche ; `from` seul → `from` + 6 jours ; `to` seul → `to` - 6 jours.
 */
final class PlanningPeriod
{
    public const MAX_DAYS = 62;
    public const DEFAULT_DAYS = 7;

    private function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
    ) {}

    /**
     * @param \DateTimeImmutable|null $from  premier jour (heure ignorée)
     * @param \DateTimeImmutable|null $to    dernier jour inclus (heure ignorée)
     * @param \DateTimeImmutable      $today date du jour dans le fuseau du studio
     *
     * @throws InvalidPlanningPeriodException si $to < $from ou si la période dépasse 62 jours
     */
    public static function create(?\DateTimeImmutable $from, ?\DateTimeImmutable $to, \DateTimeImmutable $today): self
    {
        $from = null === $from ? null : StudioWallClock::normalize($from)->setTime(0, 0);
        $to = null === $to ? null : StudioWallClock::normalize($to)->setTime(0, 0);

        if (null === $from) {
            if (null === $to) {
                $today = StudioWallClock::normalize($today)->setTime(0, 0);
                // Lundi de la semaine courante (ISO : 1 = lundi)
                $from = $today->modify(sprintf('-%d days', (int) $today->format('N') - 1));
            } else {
                $from = $to->modify(sprintf('-%d days', self::DEFAULT_DAYS - 1));
            }
        }
        $to ??= $from->modify(sprintf('+%d days', self::DEFAULT_DAYS - 1));

        if ($to < $from) {
            throw new InvalidPlanningPeriodException('La date de fin ("to") doit être postérieure ou égale à la date de début ("from").');
        }
        if ($to >= $from->modify(sprintf('+%d days', self::MAX_DAYS))) {
            throw new InvalidPlanningPeriodException(sprintf('La période du planning ne peut pas dépasser %d jours (bornes incluses).', self::MAX_DAYS));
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
