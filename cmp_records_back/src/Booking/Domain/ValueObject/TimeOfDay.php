<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidOpeningHoursException;

/**
 * Heure murale d'une journée, à la minute, de 00:00 à 24:00 inclus (24:00 = minuit en fin de journée,
 * pour un studio qui ferme à minuit).
 */
final class TimeOfDay
{
    public const END_OF_DAY = 24 * 60;

    private function __construct(
        private readonly int $minutes,
    ) {}

    /**
     * @throws InvalidOpeningHoursException si la chaîne n'est pas au format HH:MM entre 00:00 et 24:00
     */
    public static function fromString(string $value): self
    {
        if (!preg_match('/^([01]\d|2[0-4]):([0-5]\d)$/', $value, $matches)) {
            throw new InvalidOpeningHoursException(sprintf('Heure invalide « %s » : format attendu HH:MM (de 00:00 à 24:00).', $value));
        }

        return self::fromMinutes((int) $matches[1] * 60 + (int) $matches[2]);
    }

    /**
     * @throws InvalidOpeningHoursException hors de [00:00, 24:00]
     */
    public static function fromMinutes(int $minutes): self
    {
        if ($minutes < 0 || $minutes > self::END_OF_DAY) {
            throw new InvalidOpeningHoursException('Une heure doit être comprise entre 00:00 et 24:00.');
        }

        return new self($minutes);
    }

    /**
     * Heure murale d'une date (secondes ignorées).
     */
    public static function ofDateTime(\DateTimeInterface $dateTime): self
    {
        return new self((int) $dateTime->format('G') * 60 + (int) $dateTime->format('i'));
    }

    public static function endOfDay(): self
    {
        return new self(self::END_OF_DAY);
    }

    public function minutes(): int
    {
        return $this->minutes;
    }

    public function isOnGrid(int $stepMinutes): bool
    {
        return 0 === $this->minutes % $stepMinutes;
    }

    public function isBefore(self $other): bool
    {
        return $this->minutes < $other->minutes;
    }

    public function isAfter(self $other): bool
    {
        return $this->minutes > $other->minutes;
    }

    public function equals(self $other): bool
    {
        return $this->minutes === $other->minutes;
    }

    public function toString(): string
    {
        return sprintf('%02d:%02d', intdiv($this->minutes, 60), $this->minutes % 60);
    }
}
