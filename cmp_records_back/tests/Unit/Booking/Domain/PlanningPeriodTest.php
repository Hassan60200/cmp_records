<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidPlanningPeriodException;
use App\Booking\Domain\ValueObject\PlanningPeriod;
use PHPUnit\Framework\TestCase;

final class PlanningPeriodTest extends TestCase
{
    private const TODAY = '2026-12-09'; // mercredi

    public function testDefaultIsTheCurrentWeekFromMondayToSunday(): void
    {
        $period = PlanningPeriod::create(null, null, self::day(self::TODAY));

        $this->assertSame('2026-12-07', $period->from()->format('Y-m-d'));
        $this->assertSame('2026-12-13', $period->to()->format('Y-m-d'));
        $this->assertSame('2026-12-14', $period->endExclusive()->format('Y-m-d'));
        $this->assertCount(7, $period->days());
    }

    public function testOnlyOneBoundGivesAWeek(): void
    {
        $fromOnly = PlanningPeriod::create(self::day('2026-12-20'), null, self::day(self::TODAY));
        $this->assertSame(['2026-12-20', '2026-12-26'], [$fromOnly->from()->format('Y-m-d'), $fromOnly->to()->format('Y-m-d')]);

        $toOnly = PlanningPeriod::create(null, self::day('2026-12-20'), self::day(self::TODAY));
        $this->assertSame(['2026-12-14', '2026-12-20'], [$toOnly->from()->format('Y-m-d'), $toOnly->to()->format('Y-m-d')]);
    }

    public function testBoundsAreInclusiveUpTo62Days(): void
    {
        $single = PlanningPeriod::create(self::day('2026-12-09'), self::day('2026-12-09'), self::day(self::TODAY));
        $this->assertCount(1, $single->days());

        $max = PlanningPeriod::create(self::day('2026-12-01'), self::day('2027-01-31'), self::day(self::TODAY));
        $this->assertCount(62, $max->days());
    }

    public function testMoreThan62DaysIsRefused(): void
    {
        $this->expectException(InvalidPlanningPeriodException::class);
        $this->expectExceptionMessage('62 jours');

        PlanningPeriod::create(self::day('2026-12-01'), self::day('2027-02-01'), self::day(self::TODAY));
    }

    public function testEndBeforeStartIsRefused(): void
    {
        $this->expectException(InvalidPlanningPeriodException::class);

        PlanningPeriod::create(self::day('2026-12-10'), self::day('2026-12-09'), self::day(self::TODAY));
    }

    public function testDaysAcrossDaylightSavingChangeAreCalendarDays(): void
    {
        $period = PlanningPeriod::create(self::day('2027-03-27'), self::day('2027-03-29'), self::day(self::TODAY));

        $this->assertSame(['2027-03-27', '2027-03-28', '2027-03-29'], array_map(static fn (\DateTimeImmutable $d) => $d->format('Y-m-d'), $period->days()));
    }

    private static function day(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date, new \DateTimeZone('Europe/Paris'));
    }
}
