<?php

namespace App\Tests\Unit\Reporting\Application;

use App\Reporting\Application\Query\GetDashboardStats\GetDashboardStatsHandler;
use App\Reporting\Application\Query\GetDashboardStats\GetDashboardStatsQuery;
use App\Reporting\Application\ReadModel\DashboardStatsReadModelInterface;
use App\Reporting\Application\ReadModel\MonthlyBookingFigures;
use App\Reporting\Application\ReadModel\ServiceFigures;
use App\Reporting\Domain\ValueObject\StatsPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GetDashboardStatsHandlerTest extends TestCase
{
    public function testMonthsWithoutDataAreZeroAndTotalsAreSummed(): void
    {
        $readModel = new class implements DashboardStatsReadModelInterface {
            public function bookingFiguresByMonth(StatsPeriod $period): array
            {
                return [new MonthlyBookingFigures('2026-01', 2, 1, 1, 150, 12050, 1), new MonthlyBookingFigures('2026-03', 1, 0, 0, 60, 4001, 0, 2, 1365, 500)];
            }

            public function newCustomersByMonth(StatsPeriod $period): array
            {
                return ['2026-02' => 4];
            }

            public function confirmedByService(StatsPeriod $period): array
            {
                return [
                    new ServiceFigures('recording', 'Enregistrement', true, 0, 0),
                    new ServiceFigures('mixing', 'Mixage & Mastering', false, 3, 210),
                ];
            }

            public function popularSlots(StatsPeriod $period, int $limit): array
            {
                return [];
            }

            public function upcomingConfirmed(\DateTimeImmutable $now, int $limit): array
            {
                return [];
            }

            public function unreadContactMessages(): int
            {
                return 7;
            }
        };
        $paris = new \DateTimeZone('Europe/Paris');

        $stats = (new GetDashboardStatsHandler($readModel))(new GetDashboardStatsQuery(
            new \DateTimeImmutable('2026-01-01', $paris),
            new \DateTimeImmutable('2026-03-31', $paris),
            new \DateTimeImmutable('2026-05-15 12:00', $paris),
        ));

        $this->assertSame([
            ['month' => '2026-01', 'confirmed' => 2, 'cancelled' => 1, 'newCustomers' => 0, 'confirmedMinutes' => 150, 'revenueCents' => 12050, 'unpriced' => 1, 'depositsCollectedCents' => 0, 'depositsRefundedCents' => 0],
            ['month' => '2026-02', 'confirmed' => 0, 'cancelled' => 0, 'newCustomers' => 4, 'confirmedMinutes' => 0, 'revenueCents' => 0, 'unpriced' => 0, 'depositsCollectedCents' => 0, 'depositsRefundedCents' => 0],
            ['month' => '2026-03', 'confirmed' => 1, 'cancelled' => 0, 'newCustomers' => 0, 'confirmedMinutes' => 60, 'revenueCents' => 4001, 'unpriced' => 0, 'depositsCollectedCents' => 1365, 'depositsRefundedCents' => 500],
        ], $stats->monthly);
        $this->assertSame(3, $stats->confirmed);
        $this->assertSame(1, $stats->cancelled);
        $this->assertSame(1, $stats->pending);
        $this->assertSame(25.0, $stats->cancellationRate);
        $this->assertSame(210, $stats->confirmedMinutes);
        $this->assertSame(4, $stats->newCustomers);
        $this->assertSame(7, $stats->unreadMessages);
        $this->assertSame(16051, $stats->revenueCents);
        $this->assertSame(1, $stats->unpriced);
        // Acomptes et réservations jamais payées (hors annulées)
        $this->assertSame(2, $stats->unpaidExpired);
        $this->assertSame(1365, $stats->depositsCollectedCents);
        $this->assertSame(500, $stats->depositsRefundedCents);
        // Répartition par service reprise telle quelle du read model (services actifs + inactifs avec réservations)
        $this->assertSame(['recording', 'mixing'], array_map(static fn (ServiceFigures $s) => $s->service, $stats->services));
        $this->assertSame([0, 3], array_map(static fn (ServiceFigures $s) => $s->confirmed, $stats->services));
    }

    /**
     * @return iterable<string, array{int, int, float}>
     */
    public static function rates(): iterable
    {
        yield 'aucune réservation' => [0, 0, 0.0];
        yield 'aucune annulation' => [4, 0, 0.0];
        yield 'tout annulé' => [0, 2, 100.0];
        yield 'arrondi à 0,1' => [2, 1, 33.3];
        yield 'arrondi supérieur' => [1, 2, 66.7];
    }

    #[DataProvider('rates')]
    public function testCancellationRate(int $confirmed, int $cancelled, float $expected): void
    {
        $this->assertSame($expected, GetDashboardStatsHandler::cancellationRate($confirmed, $cancelled));
    }
}
