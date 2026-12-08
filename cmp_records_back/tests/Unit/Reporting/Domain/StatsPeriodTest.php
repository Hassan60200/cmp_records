<?php

namespace App\Tests\Unit\Reporting\Domain;

use App\Reporting\Domain\Exception\InvalidStatsPeriodException;
use App\Reporting\Domain\ValueObject\StatsPeriod;
use PHPUnit\Framework\TestCase;

final class StatsPeriodTest extends TestCase
{
    private static function paris(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone('Europe/Paris'));
    }

    public function testBoundsAreWholeDaysInTheStudioTimezone(): void
    {
        $period = StatsPeriod::between(self::paris('2026-03-15 18:00'), self::paris('2026-03-29 08:00'));

        $this->assertSame('2026-03-15 00:00:00 +01:00', $period->start()->format('Y-m-d H:i:s P'));
        // Fin exclue : lendemain de "to" à 00:00, après le passage à l'heure d'été
        $this->assertSame('2026-03-30 00:00:00 +02:00', $period->end()->format('Y-m-d H:i:s P'));
    }

    public function testMonthsAreClippedToThePeriod(): void
    {
        $months = StatsPeriod::between(self::paris('2025-12-15'), self::paris('2026-02-10'))->months();

        $this->assertSame(['2025-12', '2026-01', '2026-02'], array_column($months, 'month'));
        $this->assertSame('2025-12-15', $months[0]['start']->format('Y-m-d'));
        $this->assertSame('2026-01-01', $months[0]['end']->format('Y-m-d'));
        $this->assertSame('2026-02-01', $months[2]['start']->format('Y-m-d'));
        $this->assertSame('2026-02-11', $months[2]['end']->format('Y-m-d'));
    }

    public function testDefaultIsTheLastSixCalendarMonthsIncludingTheCurrentOne(): void
    {
        $period = StatsPeriod::resolve(null, null, self::paris('2026-02-28 23:30'));

        $this->assertSame('2025-09-01', $period->from()->format('Y-m-d'));
        $this->assertSame('2026-02-28', $period->to()->format('Y-m-d'));
        $this->assertCount(6, $period->months());
    }

    public function testMissingFromDefaultsToSixMonthsBeforeTo(): void
    {
        $period = StatsPeriod::resolve(null, self::paris('2026-07-10'), self::paris('2026-12-05'));

        $this->assertSame('2026-02-01', $period->from()->format('Y-m-d'));
        $this->assertSame('2026-07-10', $period->to()->format('Y-m-d'));
    }

    public function testASingleDayIsValid(): void
    {
        $period = StatsPeriod::between(self::paris('2026-05-01'), self::paris('2026-05-01'));

        $this->assertSame(['2026-05'], array_column($period->months(), 'month'));
    }

    public function testFromAfterToIsRejected(): void
    {
        $this->expectException(InvalidStatsPeriodException::class);

        StatsPeriod::between(self::paris('2026-05-02'), self::paris('2026-05-01'));
    }

    public function testAtMostOneYear(): void
    {
        $this->assertCount(12, StatsPeriod::between(self::paris('2025-01-01'), self::paris('2025-12-31'))->months());

        $this->expectException(InvalidStatsPeriodException::class);
        StatsPeriod::between(self::paris('2025-01-01'), self::paris('2026-01-01'));
    }
}
