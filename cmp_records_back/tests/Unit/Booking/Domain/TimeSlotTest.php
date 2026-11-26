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

    private static function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable('2030-01-01 '.$start), new \DateTimeImmutable('2030-01-01 '.$end));
    }
}
