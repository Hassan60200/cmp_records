<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Exception\InvalidOpeningHoursException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\ValueObject\TimeOfDay;

/**
 * Horaires d'ouverture du studio pour un jour de la semaine (une ligne par jour, identifiée par le jour).
 * Les heures sont conservées même quand le jour est fermé, pour être retrouvées à la réouverture.
 *
 * Invariants : ouverture < fermeture, heures alignées sur la grille des réservations (30 min),
 * fermeture au plus tard à 24:00 (minuit). Une séance ne passe jamais minuit.
 *
 * Pas "final" : proxies Doctrine (PHP < 8.4).
 */
class OpeningDay
{
    public const DEFAULT_OPENS_AT = '09:00';
    public const DEFAULT_CLOSES_AT = '22:00';

    /** Jour ISO-8601 (1 = lundi) : identité de la ligne. */
    private int $dayOfWeek;
    private bool $open;
    private TimeOfDay $opensAt;
    private TimeOfDay $closesAt;

    private function __construct(DayOfWeek $day, bool $open, TimeOfDay $opensAt, TimeOfDay $closesAt)
    {
        $this->dayOfWeek = $day->value;
        $this->apply($open, $opensAt, $closesAt);
    }

    /**
     * @throws InvalidOpeningHoursException si les heures sont incohérentes
     */
    public static function create(DayOfWeek $day, bool $open, TimeOfDay $opensAt, TimeOfDay $closesAt): self
    {
        return new self($day, $open, $opensAt, $closesAt);
    }

    /**
     * Horaires par défaut : ouvert de 09:00 à 22:00.
     */
    public static function byDefault(DayOfWeek $day): self
    {
        return new self($day, true, TimeOfDay::fromString(self::DEFAULT_OPENS_AT), TimeOfDay::fromString(self::DEFAULT_CLOSES_AT));
    }

    /**
     * Modifie les horaires du jour (les réservations existantes ne sont pas touchées).
     *
     * @throws InvalidOpeningHoursException si les heures sont incohérentes
     */
    public function reschedule(bool $open, TimeOfDay $opensAt, TimeOfDay $closesAt): void
    {
        $this->apply($open, $opensAt, $closesAt);
    }

    /**
     * Vrai si le jour est ouvert et que [start, end] tient entièrement dans les horaires (bornes incluses :
     * une séance peut commencer à l'heure d'ouverture et finir à l'heure de fermeture).
     */
    public function covers(TimeOfDay $start, TimeOfDay $end): bool
    {
        return $this->open && !$start->isBefore($this->opensAt) && !$end->isAfter($this->closesAt);
    }

    public function getDay(): DayOfWeek { return DayOfWeek::from($this->dayOfWeek); }
    public function isOpen(): bool { return $this->open; }
    public function getOpensAt(): TimeOfDay { return $this->opensAt; }
    public function getClosesAt(): TimeOfDay { return $this->closesAt; }

    private function apply(bool $open, TimeOfDay $opensAt, TimeOfDay $closesAt): void
    {
        $label = DayOfWeek::from($this->dayOfWeek)->label();

        if (!$opensAt->isBefore($closesAt)) {
            throw new InvalidOpeningHoursException(sprintf('Le %s, l\'heure de fermeture doit être après l\'heure d\'ouverture.', $label));
        }
        if (!$opensAt->isOnGrid(BookableSlotPolicy::GRID_MINUTES) || !$closesAt->isOnGrid(BookableSlotPolicy::GRID_MINUTES)) {
            throw new InvalidOpeningHoursException(sprintf(
                'Le %s, les heures d\'ouverture et de fermeture doivent tomber à l\'heure pile ou à la demie (grille de %d minutes).',
                $label,
                BookableSlotPolicy::GRID_MINUTES,
            ));
        }

        $this->open = $open;
        $this->opensAt = $opensAt;
        $this->closesAt = $closesAt;
    }
}
