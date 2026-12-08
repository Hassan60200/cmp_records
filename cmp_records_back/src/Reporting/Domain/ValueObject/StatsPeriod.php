<?php

namespace App\Reporting\Domain\ValueObject;

use App\Reporting\Domain\Exception\InvalidStatsPeriodException;

/**
 * Période des statistiques : du jour $from au jour $to, bornes incluses, en jours calendaires du fuseau
 * des dates reçues (celui du studio, Europe/Paris).
 *
 * - Début : $from à 00:00 ; fin (exclue) : le lendemain de $to à 00:00, soit $to jusqu'à 23:59:59 inclus.
 * - Au plus un an : $to doit être strictement avant $from + 1 an (ex. 2026-01-01 → 2026-12-31 au maximum).
 * - Par défaut : les 6 derniers mois calendaires, mois courant inclus et entier (du 1er du mois M-5 au
 *   dernier jour du mois M), pour voir aussi les séances déjà réservées dans la fin du mois courant.
 */
final class StatsPeriod
{
    public const DEFAULT_MONTHS = 6;

    private function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
    ) {}

    /**
     * @throws InvalidStatsPeriodException si $from est après $to ou si la plage dépasse un an
     */
    public static function between(\DateTimeImmutable $from, \DateTimeImmutable $to): self
    {
        $from = self::midnight($from);
        $to = self::midnight($to->setTimezone($from->getTimezone()));

        if ($from > $to) {
            throw new InvalidStatsPeriodException('La date de début doit être antérieure ou égale à la date de fin.');
        }
        if ($to >= $from->modify('+1 year')) {
            throw new InvalidStatsPeriodException('La période ne peut pas dépasser un an.');
        }

        return new self($from, $to);
    }

    /**
     * Période demandée, bornes manquantes complétées par défaut : fin = dernier jour du mois courant,
     * début = 1er jour du 5e mois avant celui de la fin (6 mois calendaires en tout).
     *
     * @throws InvalidStatsPeriodException
     */
    public static function resolve(?\DateTimeImmutable $from, ?\DateTimeImmutable $to, \DateTimeImmutable $now): self
    {
        $to ??= $now->modify('last day of this month');
        $from ??= $to->modify('first day of this month')->modify(sprintf('-%d months', self::DEFAULT_MONTHS - 1));

        return self::between($from, $to);
    }

    /** Premier jour, 00:00 (inclus). */
    public function from(): \DateTimeImmutable
    {
        return $this->from;
    }

    /** Dernier jour, 00:00 (le jour entier est inclus). */
    public function to(): \DateTimeImmutable
    {
        return $this->to;
    }

    /** Début de la période (inclus) : $from à 00:00. */
    public function start(): \DateTimeImmutable
    {
        return $this->from;
    }

    /** Fin de la période (exclue) : lendemain de $to à 00:00. */
    public function end(): \DateTimeImmutable
    {
        return $this->to->modify('+1 day');
    }

    /**
     * Mois calendaires couverts, dans l'ordre, avec leurs bornes limitées à la période
     * (le premier et le dernier mois peuvent être partiels).
     *
     * @return list<array{month: string, start: \DateTimeImmutable, end: \DateTimeImmutable}>
     */
    public function months(): array
    {
        $months = [];
        $cursor = $this->from->modify('first day of this month');
        while ($cursor < $this->end()) {
            $next = $cursor->modify('first day of next month');
            $months[] = [
                'month' => $cursor->format('Y-m'),
                'start' => max($cursor, $this->start()),
                'end' => min($next, $this->end()),
            ];
            $cursor = $next;
        }

        return $months;
    }

    private static function midnight(\DateTimeImmutable $day): \DateTimeImmutable
    {
        return $day->setTime(0, 0);
    }
}
