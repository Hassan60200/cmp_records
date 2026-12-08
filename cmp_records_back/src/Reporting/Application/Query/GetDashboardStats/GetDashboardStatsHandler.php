<?php

namespace App\Reporting\Application\Query\GetDashboardStats;

use App\Reporting\Application\ReadModel\DashboardStats;
use App\Reporting\Application\ReadModel\DashboardStatsReadModelInterface;
use App\Reporting\Application\ReadModel\MonthlyBookingFigures;
use App\Reporting\Domain\Exception\InvalidStatsPeriodException;
use App\Reporting\Domain\ValueObject\StatsPeriod;

/**
 * Statistiques du tableau de bord admin (côté lecture : aucun agrégat chargé).
 */
final class GetDashboardStatsHandler
{
    public const UPCOMING_LIMIT = 5;
    public const POPULAR_SLOTS_LIMIT = 5;

    public function __construct(
        private readonly DashboardStatsReadModelInterface $readModel,
    ) {}

    /**
     * @throws InvalidStatsPeriodException
     */
    public function __invoke(GetDashboardStatsQuery $query): DashboardStats
    {
        $period = StatsPeriod::resolve($query->from, $query->to, $query->now);

        $bookings = [];
        foreach ($this->readModel->bookingFiguresByMonth($period) as $figures) {
            $bookings[$figures->month] = $figures;
        }
        $newCustomers = $this->readModel->newCustomersByMonth($period);

        $monthly = [];
        $confirmed = $cancelled = $pending = $minutes = $customers = $revenue = $unpriced = 0;
        $unpaidExpired = $depositsCollected = $depositsRefunded = 0;
        foreach ($period->months() as ['month' => $month]) {
            $figures = $bookings[$month] ?? new MonthlyBookingFigures($month, 0, 0, 0, 0, 0, 0);
            $row = [
                'month' => $month,
                'confirmed' => $figures->confirmed,
                'cancelled' => $figures->cancelled,
                'newCustomers' => $newCustomers[$month] ?? 0,
                'confirmedMinutes' => $figures->confirmedMinutes,
                'revenueCents' => $figures->revenueCents,
                'unpriced' => $figures->unpriced,
                'depositsCollectedCents' => $figures->depositsCollectedCents,
                'depositsRefundedCents' => $figures->depositsRefundedCents,
            ];
            $monthly[] = $row;

            $confirmed += $row['confirmed'];
            $cancelled += $row['cancelled'];
            $pending += $figures->pending;
            $minutes += $row['confirmedMinutes'];
            $customers += $row['newCustomers'];
            $revenue += $row['revenueCents'];
            $unpriced += $row['unpriced'];
            $unpaidExpired += $figures->unpaidExpired;
            $depositsCollected += $row['depositsCollectedCents'];
            $depositsRefunded += $row['depositsRefundedCents'];
        }

        return new DashboardStats(
            period: $period,
            confirmed: $confirmed,
            cancelled: $cancelled,
            pending: $pending,
            cancellationRate: self::cancellationRate($confirmed, $cancelled),
            confirmedMinutes: $minutes,
            newCustomers: $customers,
            unreadMessages: $this->readModel->unreadContactMessages(),
            monthly: $monthly,
            services: $this->readModel->confirmedByService($period),
            upcoming: $this->readModel->upcomingConfirmed($query->now, self::UPCOMING_LIMIT),
            popularSlots: $this->readModel->popularSlots($period, self::POPULAR_SLOTS_LIMIT),
            revenueCents: $revenue,
            unpriced: $unpriced,
            unpaidExpired: $unpaidExpired,
            depositsCollectedCents: $depositsCollected,
            depositsRefundedCents: $depositsRefunded,
        );
    }

    /**
     * Pourcentage d'annulées parmi les réservations confirmées ou annulées, arrondi à 0,1 ; 0 s'il n'y en a aucune.
     */
    public static function cancellationRate(int $confirmed, int $cancelled): float
    {
        $total = $confirmed + $cancelled;

        return 0 === $total ? 0.0 : round($cancelled * 100 / $total, 1);
    }
}
