<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Exception\InvalidOpeningHoursException;
use App\Booking\Domain\ValueObject\TimeOfDay;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OpeningHoursTest extends TestCase
{
    public function testDefaultWeekIsOpenFrom9To22EveryDay(): void
    {
        $week = WeeklyOpeningHours::byDefault();

        $this->assertCount(7, $week->all());
        foreach ($week->all() as $index => $day) {
            $this->assertSame($index + 1, $day->getDay()->value);
            $this->assertTrue($day->isOpen());
            $this->assertSame('09:00', $day->getOpensAt()->toString());
            $this->assertSame('22:00', $day->getClosesAt()->toString());
        }
    }

    public function testTimeOfDayAcceptsMidnightAsEndOfDay(): void
    {
        $this->assertSame(1440, TimeOfDay::fromString('24:00')->minutes());
        $this->assertSame('00:00', TimeOfDay::fromString('00:00')->toString());
    }

    #[DataProvider('invalidTimes')]
    public function testTimeOfDayRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidOpeningHoursException::class);

        TimeOfDay::fromString($value);
    }

    /**
     * @return iterable<int, array{string}>
     */
    public static function invalidTimes(): iterable
    {
        yield ['24:30'];
        yield ['25:00'];
        yield ['9:00'];
        yield ['09:60'];
        yield ['09h00'];
        yield [''];
    }

    #[DataProvider('invalidDays')]
    public function testOpeningDayRejectsInconsistentHours(string $opensAt, string $closesAt): void
    {
        $this->expectException(InvalidOpeningHoursException::class);

        OpeningDay::create(DayOfWeek::MONDAY, true, TimeOfDay::fromString($opensAt), TimeOfDay::fromString($closesAt));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidDays(): iterable
    {
        yield 'fermeture avant ouverture' => ['22:00', '09:00'];
        yield 'fermeture = ouverture' => ['09:00', '09:00'];
        yield 'ouverture hors grille' => ['09:15', '22:00'];
        yield 'fermeture hors grille' => ['09:00', '21:45'];
    }

    public function testRescheduleKeepsTheDayAndValidates(): void
    {
        $day = OpeningDay::byDefault(DayOfWeek::SUNDAY);
        $day->reschedule(false, TimeOfDay::fromString('10:00'), TimeOfDay::fromString('18:00'));

        $this->assertSame(DayOfWeek::SUNDAY, $day->getDay());
        $this->assertFalse($day->isOpen());
        $this->assertSame('10:00', $day->getOpensAt()->toString());

        $this->expectException(InvalidOpeningHoursException::class);
        $day->reschedule(true, TimeOfDay::fromString('18:00'), TimeOfDay::fromString('10:00'));
    }

    public function testWeekRequiresTheSevenDaysOnce(): void
    {
        $days = array_map(OpeningDay::byDefault(...), DayOfWeek::cases());
        array_pop($days);

        try {
            WeeklyOpeningHours::fromDays($days);
            $this->fail('Semaine incomplète acceptée');
        } catch (InvalidOpeningHoursException $e) {
            $this->assertStringContainsString('dimanche', $e->getMessage());
        }

        $this->expectException(InvalidOpeningHoursException::class);
        WeeklyOpeningHours::fromDays([...$days, OpeningDay::byDefault(DayOfWeek::MONDAY)]);
    }
}
