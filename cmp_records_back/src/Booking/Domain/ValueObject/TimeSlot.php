<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidBookingException;

final class TimeSlot
{
    private function __construct(
        private readonly \DateTimeImmutable $startAt,
        private readonly \DateTimeImmutable $endAt,
    ) {}

    public static function create(
        \DateTimeImmutable $startAt,
        \DateTimeImmutable $endAt,
    ): self {
        if ($endAt <= $startAt) {
            throw new InvalidBookingException('"endAt" must be after "startAt".');
        }

        return new self($startAt, $endAt);
    }

    public function isPast(?\DateTimeImmutable $now = null): bool
    {
        return $this->startAt < ($now ?? new \DateTimeImmutable());
    }

    /**
     * Les créneaux bout à bout (fin de l'un = début de l'autre) ne se chevauchent pas.
     */
    public function overlaps(self $other): bool
    {
        return $this->startAt < $other->endAt && $other->startAt < $this->endAt;
    }

    public function totalTime(): string
    {
        return $this->startAt->diff($this->endAt)->format('%H:%I:%S');
    }

    /**
     * Durée en minutes, mesurée en heures murales du studio (10:00 → 11:30 = 90, même un jour de changement d'heure).
     */
    public function durationMinutes(): int
    {
        $seconds = StudioWallClock::normalize($this->endAt)->getTimestamp() - StudioWallClock::normalize($this->startAt)->getTimestamp();

        return intdiv($seconds, 60);
    }

    public function getStartAt(): \DateTimeImmutable { return $this->startAt; }
    public function getEndAt(): \DateTimeImmutable { return $this->endAt; }
}
