<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\OpeningDay;
use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Domain\Enum\DayOfWeek;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\ValueObject\TimeOfDay;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Semaine de test : lundi 7 janvier 2030 → dimanche 13 janvier 2030.
 * Horaires : 09:00-22:00 tous les jours, sauf dimanche fermé et samedi 10:00-24:00.
 */
final class BookableSlotPolicyTest extends TestCase
{
    private const NOW = '2029-12-01 12:00:00';

    #[DataProvider('bookableSlots')]
    public function testSlotIsBookable(string $start, string $end): void
    {
        $this->policy()->assertBookable(self::slot($start, $end), self::week(), []);

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function bookableSlots(): iterable
    {
        yield 'en pleine journée' => ['2030-01-07 14:00', '2030-01-07 16:00'];
        yield 'début à l\'ouverture' => ['2030-01-07 09:00', '2030-01-07 10:00'];
        yield 'fin à la fermeture' => ['2030-01-07 21:00', '2030-01-07 22:00'];
        yield 'journée complète' => ['2030-01-07 09:00', '2030-01-07 22:00'];
        yield 'demi-heures' => ['2030-01-07 10:30', '2030-01-07 11:30'];
        yield 'fin à minuit quand le studio ferme à 24:00' => ['2030-01-12 23:00', '2030-01-13 00:00'];
    }

    #[DataProvider('refusedSlots')]
    public function testSlotIsRefused(string $start, string $end, string $expectedMessage): void
    {
        try {
            $this->policy()->assertBookable(self::slot($start, $end), self::week(), []);
            $this->fail('SlotNotBookableException attendue');
        } catch (SlotNotBookableException $e) {
            $this->assertStringContainsString($expectedMessage, $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function refusedSlots(): iterable
    {
        yield 'jour fermé' => ['2030-01-13 10:00', '2030-01-13 11:00', 'Le studio est fermé le dimanche.'];
        yield 'début avant l\'ouverture' => ['2030-01-07 08:30', '2030-01-07 10:00', 'en dehors des horaires d\'ouverture du studio le lundi (09:00 - 22:00)'];
        yield 'fin après la fermeture' => ['2030-01-07 21:30', '2030-01-07 22:30', 'en dehors des horaires'];
        yield 'entièrement après la fermeture' => ['2030-01-07 22:00', '2030-01-07 23:00', 'en dehors des horaires'];
        yield 'fin à minuit quand le studio ferme à 22:00' => ['2030-01-07 21:00', '2030-01-08 00:00', 'en dehors des horaires'];
        yield 'séance qui passe minuit' => ['2030-01-12 23:00', '2030-01-13 01:00', 'au plus tard à minuit'];
        yield 'séance sur deux jours' => ['2030-01-07 10:00', '2030-01-08 10:00', 'au plus tard à minuit'];
        yield 'début hors grille' => ['2030-01-07 10:15', '2030-01-07 11:00', 'tranches de 30 minutes'];
        yield 'fin hors grille' => ['2030-01-07 10:00', '2030-01-07 11:45', 'tranches de 30 minutes'];
        yield 'secondes' => ['2030-01-07 10:00:30', '2030-01-07 11:00', 'tranches de 30 minutes'];
    }

    #[DataProvider('overlappingClosures')]
    public function testSlotOverlappingAClosureIsRefused(string $closureStart, string $closureEnd): void
    {
        $closure = StudioClosure::forPeriod(new \DateTimeImmutable($closureStart), new \DateTimeImmutable($closureEnd), ClosureReason::MAINTENANCE, null, new \DateTimeImmutable(self::NOW));

        $this->expectException(SlotNotBookableException::class);
        $this->expectExceptionMessage('Le studio est fermé du 07/01/2030');

        $this->policy()->assertBookable(self::slot('2030-01-07 14:00', '2030-01-07 16:00'), self::week(), [$closure]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function overlappingClosures(): iterable
    {
        yield 'couvre le début' => ['2030-01-07 12:00', '2030-01-07 14:30'];
        yield 'couvre la fin' => ['2030-01-07 15:30', '2030-01-07 18:00'];
        yield 'à l\'intérieur' => ['2030-01-07 14:30', '2030-01-07 15:00'];
        yield 'englobe le créneau' => ['2030-01-07 00:00', '2030-01-08 00:00'];
        yield 'identique' => ['2030-01-07 14:00', '2030-01-07 16:00'];
    }

    public function testAdjacentClosuresDoNotBlockTheSlot(): void
    {
        $now = new \DateTimeImmutable(self::NOW);
        $before = StudioClosure::forPeriod(new \DateTimeImmutable('2030-01-07 09:00'), new \DateTimeImmutable('2030-01-07 14:00'), ClosureReason::MAINTENANCE, null, $now);
        $after = StudioClosure::forPeriod(new \DateTimeImmutable('2030-01-07 16:00'), new \DateTimeImmutable('2030-01-07 22:00'), ClosureReason::MAINTENANCE, null, $now);

        // Fin de fermeture = début de séance (et fin de séance = début de fermeture) : autorisé
        $this->policy()->assertBookable(self::slot('2030-01-07 14:00', '2030-01-07 16:00'), self::week(), [$before, $after]);

        $this->addToAssertionCount(1);
    }

    public function testFullDayClosureBlocksEveryDayUpToTheLastOneIncluded(): void
    {
        $now = new \DateTimeImmutable(self::NOW);
        $closure = StudioClosure::forFullDays(new \DateTimeImmutable('2030-01-08'), new \DateTimeImmutable('2030-01-09'), ClosureReason::VACATION, 'Congés d\'hiver', $now);

        foreach (['2030-01-08', '2030-01-09'] as $day) {
            try {
                $this->policy()->assertBookable(self::slot($day.' 21:00', $day.' 22:00'), self::week(), [$closure]);
                $this->fail('Le '.$day.' devrait être fermé');
            } catch (SlotNotBookableException $e) {
                $this->assertSame('Le studio est fermé du 08/01/2030 au 09/01/2030 inclus (Congés) : choisissez un autre créneau.', $e->getMessage());
            }
        }

        // Veille et lendemain de la fermeture : réservables
        $this->policy()->assertBookable(self::slot('2030-01-07 21:00', '2030-01-07 22:00'), self::week(), [$closure]);
        $this->policy()->assertBookable(self::slot('2030-01-10 09:00', '2030-01-10 10:00'), self::week(), [$closure]);
    }

    public function testWallClockIsUsedWhateverTheTimezoneOfTheObjects(): void
    {
        // 09:00 à Paris = 08:00 UTC : c'est l'heure murale (09:00) qui compte, pas l'instant
        $slot = TimeSlot::create(
            new \DateTimeImmutable('2030-01-07 09:00', new \DateTimeZone('Europe/Paris')),
            new \DateTimeImmutable('2030-01-07 10:00', new \DateTimeZone('Europe/Paris')),
        );
        $closure = StudioClosure::forPeriod(
            new \DateTimeImmutable('2030-01-07 08:00', new \DateTimeZone('UTC')),
            new \DateTimeImmutable('2030-01-07 09:00', new \DateTimeZone('UTC')),
            ClosureReason::MAINTENANCE,
            null,
            new \DateTimeImmutable(self::NOW),
        );

        $this->policy()->assertBookable($slot, self::week(), [$closure]);

        $this->addToAssertionCount(1);
    }

    #[DataProvider('slotsAllowedByTheOverride')]
    public function testOverrideLiftsWeeklyOpeningHours(string $start, string $end): void
    {
        // Refusé sans dérogation…
        try {
            $this->policy()->assertBookable(self::slot($start, $end), self::week(), []);
            $this->fail('SlotNotBookableException attendue sans dérogation');
        } catch (SlotNotBookableException) {
        }

        // … accepté avec
        $this->policy()->assertBookable(self::slot($start, $end), self::week(), [], overrideOpeningHours: true);
        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slotsAllowedByTheOverride(): iterable
    {
        yield 'avant l\'ouverture' => ['2030-01-07 07:00', '2030-01-07 09:00'];
        yield 'après la fermeture' => ['2030-01-07 21:00', '2030-01-07 23:30'];
        yield 'fin à minuit un jour qui ferme à 22:00' => ['2030-01-07 22:00', '2030-01-08 00:00'];
        yield 'jour fermé de la semaine type' => ['2030-01-13 10:00', '2030-01-13 11:00'];
    }

    #[DataProvider('slotsRefusedEvenWithTheOverride')]
    public function testOverrideDoesNotLiftGridMidnightNorClosures(string $start, string $end, string $expectedMessage): void
    {
        $closure = StudioClosure::forFullDays(new \DateTimeImmutable('2030-01-09'), new \DateTimeImmutable('2030-01-09'), ClosureReason::VACATION, null, new \DateTimeImmutable(self::NOW));

        try {
            $this->policy()->assertBookable(self::slot($start, $end), self::week(), [$closure], overrideOpeningHours: true);
            $this->fail('SlotNotBookableException attendue malgré la dérogation');
        } catch (SlotNotBookableException $e) {
            $this->assertStringContainsString($expectedMessage, $e->getMessage());
        }
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function slotsRefusedEvenWithTheOverride(): iterable
    {
        yield 'hors grille' => ['2030-01-07 07:15', '2030-01-07 09:00', 'tranches de 30 minutes'];
        yield 'à cheval sur minuit' => ['2030-01-07 23:00', '2030-01-08 01:00', 'au plus tard à minuit'];
        yield 'fermeture exceptionnelle' => ['2030-01-09 07:00', '2030-01-09 08:00', 'Le studio est fermé le 09/01/2030'];
    }

    private function policy(): BookableSlotPolicy
    {
        return new BookableSlotPolicy();
    }

    private static function slot(string $start, string $end): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable($start), new \DateTimeImmutable($end));
    }

    private static function week(): WeeklyOpeningHours
    {
        return WeeklyOpeningHours::fromDays(array_map(static fn (DayOfWeek $day): OpeningDay => match ($day) {
            DayOfWeek::SUNDAY => OpeningDay::create($day, false, TimeOfDay::fromString('09:00'), TimeOfDay::fromString('22:00')),
            DayOfWeek::SATURDAY => OpeningDay::create($day, true, TimeOfDay::fromString('10:00'), TimeOfDay::fromString('24:00')),
            default => OpeningDay::byDefault($day),
        }, DayOfWeek::cases()));
    }
}
