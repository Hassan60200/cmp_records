<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidServiceException;

/**
 * Durée minimale d'une séance pour un service, en minutes : multiple de 30 (grille des créneaux),
 * de 30 min à 24 h.
 */
final class MinimumDuration
{
    public const STEP_MINUTES = 30;
    public const MAX_MINUTES = 24 * 60;

    private function __construct(
        private readonly int $minutes,
    ) {}

    /**
     * @throws InvalidServiceException si la durée n'est pas un multiple de 30 entre 30 min et 24 h
     */
    public static function ofMinutes(int $minutes): self
    {
        if ($minutes < self::STEP_MINUTES || $minutes > self::MAX_MINUTES || 0 !== $minutes % self::STEP_MINUTES) {
            throw new InvalidServiceException(sprintf(
                'La durée minimale doit être un multiple de %d minutes, entre %d minutes et %d heures.',
                self::STEP_MINUTES,
                self::STEP_MINUTES,
                intdiv(self::MAX_MINUTES, 60),
            ));
        }

        return new self($minutes);
    }

    public function minutes(): int
    {
        return $this->minutes;
    }

    public function allows(int $minutes): bool
    {
        return $minutes >= $this->minutes;
    }

    /**
     * "30 min", "1 h", "1 h 30".
     */
    public function label(): string
    {
        return self::formatMinutes($this->minutes);
    }

    public static function formatMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        if (0 === $hours) {
            return sprintf('%d min', $rest);
        }

        return 0 === $rest ? sprintf('%d h', $hours) : sprintf('%d h %02d', $hours, $rest);
    }
}
