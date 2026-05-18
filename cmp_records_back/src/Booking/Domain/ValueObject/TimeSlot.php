<?php

// src/Booking/Domain/ValueObject/TimeSlot.php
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
            throw new InvalidBookingException('End time must be after start time.');
        }

        return new self($startAt, $endAt);
    }

    public function isPast(): bool
    {
        return $this->startAt < new \DateTimeImmutable();
    }

    public function totalTime(): string
    {
        return $this->startAt->diff($this->endAt)->format('%H:%I:%S');
    }

    public function getStartAt(): \DateTimeImmutable { return $this->startAt; }
    public function getEndAt(): \DateTimeImmutable { return $this->endAt; }
}
