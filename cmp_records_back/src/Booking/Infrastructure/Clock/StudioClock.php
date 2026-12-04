<?php

namespace App\Booking\Infrastructure\Clock;

use Psr\Clock\ClockInterface;

/**
 * Heure courante dans le fuseau du studio. Les heures de séance sont saisies et stockées en heure locale
 * du studio (voir BookingController), c'est donc dans ce fuseau que « demain » est calculé.
 */
final class StudioClock
{
    public const TIMEZONE = 'Europe/Paris';

    public function __construct(
        private readonly ClockInterface $clock,
    ) {}

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone(self::TIMEZONE));
    }
}
