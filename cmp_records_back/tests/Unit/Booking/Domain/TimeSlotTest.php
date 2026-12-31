<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\ValueObject\TimeSlot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TimeSlotTest extends TestCase
{
    public function testEndMustBeAfterStart(): void
    {
        $this->expectException(InvalidBookingException::class);

        TimeSlot::create(new \DateTimeImmutable('2030-01-01 15:00'), new \DateTimeImmutable('2030-01-01 14:00'));
    }

    public function testEmptySlotIsRefused(): void
    {
        $this->expectException(InvalidBookingException::class);

        TimeSlot::create(new \DateTimeImmutable('2030-01-01 14:00'), new \DateTimeImmutable('2030-01-01 14:00'));
    }

    public function testTotalTime(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('2030-01-01 14:00'), new \DateTimeImmutable('2030-01-01 16:30'));

        $this->assertSame('02:30:00', $slot->totalTime());
    }

    public function testIsPast(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('2030-01-01 14:00'), new \DateTimeImmutable('2030-01-01 15:00'));

        $this->assertFalse($slot->isPast(new \DateTimeImmutable('2030-01-01 13:59')));
        $this->assertTrue($slot->isPast(new \DateTimeImmutable('2030-01-01 14:01')));
    }

    #[DataProvider('overlapCases')]
    public function testOverlaps(string $otherStart, string $otherEnd, bool $expected): void
    {
        $slot = self::slot('14:00', '16:00');

        $this->assertSame($expected, $slot->overlaps(self::slot($otherStart, $otherEnd)));
        $this->assertSame($expected, self::slot($otherStart, $otherEnd)->overlaps($slot), 'symétrique');
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function overlapCases(): iterable
    {
        yield 'identique' => ['14:00', '16:00', true];
        yield 'chevauche la fin' => ['15:00', '17:00', true];
        yield 'chevauche le début' => ['13:00', '15:00', true];
        yield 'inclus' => ['14:30', '15:00', true];
        yield 'englobant' => ['13:00', '17:00', true];
        yield 'bout à bout après' => ['16:00', '17:00', false];
        yield 'bout à bout avant' => ['12:00', '14:00', false];
        yield 'disjoint' => ['18:00', '19:00', false];
    }

    public function testDurationInMinutes(): void
    {
        $this->assertSame(30, self::slot('10:00', '10:30')->durationMinutes());
        $this->assertSame(90, self::slot('10:00', '11:30')->durationMinutes());
    }

    public function testDurationIsMeasuredInWallClockTimeOnDaylightSavingDays(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        // 29 mars 2026 : 02:00 → 03:00 à Paris ; de 01:00 à 04:00 il s'écoule 2 h réelles, mais 3 h sur l'horloge du studio
        $slot = TimeSlot::create(new \DateTimeImmutable('2026-03-29 01:00', $paris), new \DateTimeImmutable('2026-03-29 04:00', $paris));

        $this->assertSame(180, $slot->durationMinutes());
    }

    private static function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable('2030-01-01 '.$start), new \DateTimeImmutable('2030-01-01 '.$end));
    }
}
