<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Domain\Exception\InvalidAvailabilityPeriodException;
use App\Booking\Domain\Exception\InvalidStudioClosureException;
use App\Booking\Domain\ValueObject\AvailabilityPeriod;
use PHPUnit\Framework\TestCase;

final class StudioClosureTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2030-01-01 12:00:00');
    }

    public function testFullDaysClosureRunsFromFirstDayMidnightToTheDayAfterTheLastOne(): void
    {
        $closure = StudioClosure::forFullDays(new \DateTimeImmutable('2030-12-24 15:00'), new \DateTimeImmutable('2030-12-25'), ClosureReason::PUBLIC_HOLIDAY, '  Noël  ', $this->now);

        $this->assertTrue($closure->isAllDay());
        $this->assertSame('2030-12-24 00:00:00', $closure->getStartAt()->format('Y-m-d H:i:s'));
        $this->assertSame('2030-12-26 00:00:00', $closure->getEndAt()->format('Y-m-d H:i:s'));
        $this->assertSame('Noël', $closure->getComment());
    }

    public function testEmptyCommentBecomesNull(): void
    {
        $closure = StudioClosure::forPeriod(new \DateTimeImmutable('2030-02-01 10:00'), new \DateTimeImmutable('2030-02-01 12:00'), ClosureReason::MAINTENANCE, '   ', $this->now);

        $this->assertNull($closure->getComment());
        $this->assertFalse($closure->isAllDay());
    }

    public function testEndMustBeAfterStart(): void
    {
        $this->expectException(InvalidStudioClosureException::class);

        StudioClosure::forPeriod(new \DateTimeImmutable('2030-02-01 12:00'), new \DateTimeImmutable('2030-02-01 12:00'), ClosureReason::MAINTENANCE, null, $this->now);
    }

    public function testLastDayCannotPrecedeFirstDay(): void
    {
        $this->expectException(InvalidStudioClosureException::class);

        StudioClosure::forFullDays(new \DateTimeImmutable('2030-02-02'), new \DateTimeImmutable('2030-02-01'), ClosureReason::VACATION, null, $this->now);
    }

    public function testPastClosureIsRefusedButOngoingOneIsAccepted(): void
    {
        StudioClosure::forPeriod(new \DateTimeImmutable('2030-01-01 08:00'), new \DateTimeImmutable('2030-01-01 13:00'), ClosureReason::MAINTENANCE, null, $this->now);

        $this->expectException(InvalidStudioClosureException::class);
        StudioClosure::forPeriod(new \DateTimeImmutable('2030-01-01 08:00'), new \DateTimeImmutable('2030-01-01 12:00'), ClosureReason::MAINTENANCE, null, $this->now);
    }

    public function testCommentLengthIsLimited(): void
    {
        $this->expectException(InvalidStudioClosureException::class);

        StudioClosure::forPeriod(new \DateTimeImmutable('2030-02-01 10:00'), new \DateTimeImmutable('2030-02-01 12:00'), ClosureReason::OTHER, str_repeat('é', 256), $this->now);
    }

    public function testAvailabilityPeriodDefaultsToThreeMonths(): void
    {
        $period = AvailabilityPeriod::create(null, null, new \DateTimeImmutable('2030-01-15 18:30'));

        $this->assertSame('2030-01-15', $period->from()->format('Y-m-d'));
        $this->assertSame('2030-04-14', $period->to()->format('Y-m-d'));
        $this->assertSame('2030-04-15', $period->endExclusive()->format('Y-m-d'));
        $this->assertCount(90, $period->days());
    }

    public function testAvailabilityPeriodIsLimitedToThreeMonths(): void
    {
        AvailabilityPeriod::create(new \DateTimeImmutable('2030-01-01'), new \DateTimeImmutable('2030-03-31'), $this->now);

        $this->expectException(InvalidAvailabilityPeriodException::class);
        AvailabilityPeriod::create(new \DateTimeImmutable('2030-01-01'), new \DateTimeImmutable('2030-04-01'), $this->now);
    }

    public function testAvailabilityPeriodCannotBeReversed(): void
    {
        $this->expectException(InvalidAvailabilityPeriodException::class);

        AvailabilityPeriod::create(new \DateTimeImmutable('2030-01-02'), new \DateTimeImmutable('2030-01-01'), $this->now);
    }
}
