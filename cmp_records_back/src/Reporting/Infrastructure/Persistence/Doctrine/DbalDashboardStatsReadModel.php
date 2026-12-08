<?php

namespace App\Reporting\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\PaymentStatus;
use App\Reporting\Application\ReadModel\DashboardStatsReadModelInterface;
use App\Reporting\Application\ReadModel\MonthlyBookingFigures;
use App\Reporting\Application\ReadModel\PopularSlot;
use App\Reporting\Application\ReadModel\ServiceFigures;
use App\Reporting\Application\ReadModel\UpcomingBooking;
use App\Reporting\Domain\ValueObject\StatsPeriod;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Statistiques admin en requêtes SQL agrégées (MySQL), sur les tables des contextes Booking, User et Contact.
 *
 * Acomptes (table payment) : rattachés, comme les réservations, au mois de la **séance** ; « encaissés » = payés
 * (statut paid ou refunded), « remboursés » = refunded. Une réservation annulée dont l'acompte n'a jamais été payé
 * (paiement expired) est comptée à part (unpaid_expired), pas comme une annulation.
 *
 * Fuseaux (aucun CONVERT_TZ : les tables de fuseaux de MySQL sont souvent absentes, notamment dans le conteneur) :
 * - booking.start_at / end_at sont l'heure locale du studio (Europe/Paris, saisie du client, sans fuseau) :
 *   les bornes sont passées en heure de Paris et le mois / jour / heure se lisent directement en SQL ;
 * - users.created_at est écrit par PHP (new \DateTimeImmutable()) sans fuseau, donc dans le fuseau PHP par défaut
 *   (date.timezone, Europe/Paris sous Docker, souvent UTC ailleurs) : les bornes de chaque mois de Paris sont
 *   converties dans ce fuseau côté PHP, et le regroupement par mois se fait par jointure sur une table dérivée
 *   de ces bornes.
 */
final class DbalDashboardStatsReadModel implements DashboardStatsReadModelInterface
{
    private const DATETIME = 'Y-m-d H:i:s';
    private const STUDIO_TIMEZONE = 'Europe/Paris';

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function bookingFiguresByMonth(StatsPeriod $period): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT DATE_FORMAT(b.start_at, '%Y-%m') AS month,
                       SUM(b.status = :confirmed) AS confirmed,
                       SUM(b.status = :cancelled AND (p.status IS NULL OR p.status <> :expired)) AS cancelled,
                       COALESCE(SUM(b.status = :cancelled AND p.status = :expired), 0) AS unpaid_expired,
                       SUM(b.status = :pending) AS pending,
                       COALESCE(SUM(CASE WHEN b.status = :confirmed THEN TIMESTAMPDIFF(MINUTE, b.start_at, b.end_at) END), 0) AS confirmed_minutes,
                       COALESCE(SUM(CASE WHEN b.status = :confirmed THEN b.price_cents END), 0) AS revenue_cents,
                       SUM(b.status = :confirmed AND b.price_cents IS NULL) AS unpriced,
                       COALESCE(SUM(CASE WHEN p.status IN (:paid, :refunded) THEN p.amount_cents END), 0) AS deposits_collected_cents,
                       COALESCE(SUM(CASE WHEN p.status = :refunded THEN p.amount_cents END), 0) AS deposits_refunded_cents
                FROM booking b
                LEFT JOIN payment p ON p.booking_id = b.uuid
                WHERE b.start_at >= :start AND b.start_at < :end
                GROUP BY DATE_FORMAT(b.start_at, '%Y-%m')
                ORDER BY month
                SQL,
            [
                ...$this->statuses(),
                'expired' => PaymentStatus::EXPIRED->value,
                'paid' => PaymentStatus::PAID->value,
                'refunded' => PaymentStatus::REFUNDED->value,
                ...$this->studioBounds($period),
            ],
        );

        return array_map(static fn (array $row): MonthlyBookingFigures => new MonthlyBookingFigures(
            (string) $row['month'],
            (int) $row['confirmed'],
            (int) $row['cancelled'],
            (int) $row['pending'],
            (int) $row['confirmed_minutes'],
            (int) $row['revenue_cents'],
            (int) $row['unpriced'],
            (int) $row['unpaid_expired'],
            (int) $row['deposits_collected_cents'],
            (int) $row['deposits_refunded_cents'],
        ), $rows);
    }

    public function newCustomersByMonth(StatsPeriod $period): array
    {
        $storage = new \DateTimeZone(date_default_timezone_get());
        $months = [];
        $params = [];
        foreach ($period->months() as $i => $month) {
            $months[] = sprintf('SELECT :m%1$d AS month, CAST(:s%1$d AS DATETIME) AS start_at, CAST(:e%1$d AS DATETIME) AS end_at', $i);
            $params['m'.$i] = $month['month'];
            $params['s'.$i] = $month['start']->setTimezone($storage)->format(self::DATETIME);
            $params['e'.$i] = $month['end']->setTimezone($storage)->format(self::DATETIME);
        }

        $rows = $this->connection->fetchAllAssociative(
            sprintf(
                <<<'SQL'
                    SELECT m.month, COUNT(u.id) AS customers
                    FROM (%s) m
                    LEFT JOIN users u
                        ON u.created_at >= m.start_at AND u.created_at < m.end_at
                        AND NOT JSON_CONTAINS(u.roles, JSON_QUOTE(:admin))
                    GROUP BY m.month
                    SQL,
                implode(' UNION ALL ', $months),
            ),
            [...$params, 'admin' => 'ROLE_ADMIN'],
        );

        $customers = [];
        foreach ($rows as $row) {
            $customers[(string) $row['month']] = (int) $row['customers'];
        }

        return $customers;
    }

    public function confirmedByService(StatsPeriod $period): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT s.slug, s.name, s.is_active,
                       COUNT(b.id) AS confirmed,
                       COALESCE(SUM(TIMESTAMPDIFF(MINUTE, b.start_at, b.end_at)), 0) AS confirmed_minutes,
                       COALESCE(SUM(b.price_cents), 0) AS revenue_cents,
                       COALESCE(SUM(b.id IS NOT NULL AND b.price_cents IS NULL), 0) AS unpriced
                FROM service s
                LEFT JOIN booking b
                    ON b.service_id = s.id AND b.status = :confirmed AND b.start_at >= :start AND b.start_at < :end
                GROUP BY s.id, s.slug, s.name, s.is_active, s.display_order
                HAVING s.is_active = 1 OR COUNT(b.id) > 0
                ORDER BY s.display_order ASC, s.name ASC
                SQL,
            [
                'confirmed' => BookingStatus::CONFIRMED->value,
                ...$this->studioBounds($period),
            ],
        );

        return array_map(static fn (array $row): ServiceFigures => new ServiceFigures(
            (string) $row['slug'],
            (string) $row['name'],
            (bool) $row['is_active'],
            (int) $row['confirmed'],
            (int) $row['confirmed_minutes'],
            (int) $row['revenue_cents'],
            (int) $row['unpriced'],
        ), $rows);
    }

    public function popularSlots(StatsPeriod $period, int $limit): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT WEEKDAY(b.start_at) + 1 AS day_of_week, HOUR(b.start_at) AS start_hour, COUNT(*) AS confirmed
                FROM booking b
                WHERE b.status = :confirmed AND b.start_at >= :start AND b.start_at < :end
                GROUP BY day_of_week, start_hour
                ORDER BY confirmed DESC, day_of_week ASC, start_hour ASC
                LIMIT :limit
                SQL,
            [
                'confirmed' => BookingStatus::CONFIRMED->value,
                ...$this->studioBounds($period),
                'limit' => $limit,
            ],
            ['limit' => ParameterType::INTEGER],
        );

        return array_map(static fn (array $row): PopularSlot => new PopularSlot(
            (int) $row['day_of_week'],
            (int) $row['start_hour'],
            (int) $row['confirmed'],
        ), $rows);
    }

    public function upcomingConfirmed(\DateTimeImmutable $now, int $limit): array
    {
        $studio = new \DateTimeZone(self::STUDIO_TIMEZONE);
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT b.id, b.start_at, b.end_at, s.slug AS service, s.name AS service_name, u.first_name, u.last_name
                FROM booking b
                INNER JOIN users u ON u.id = b.user_id
                INNER JOIN service s ON s.id = b.service_id
                WHERE b.status = :confirmed AND b.start_at > :now
                ORDER BY b.start_at ASC, b.id ASC
                LIMIT :limit
                SQL,
            [
                'confirmed' => BookingStatus::CONFIRMED->value,
                'now' => $now->setTimezone($studio)->format(self::DATETIME),
                'limit' => $limit,
            ],
            ['limit' => ParameterType::INTEGER],
        );

        return array_map(static fn (array $row): UpcomingBooking => new UpcomingBooking(
            (int) $row['id'],
            new \DateTimeImmutable($row['start_at'], $studio),
            new \DateTimeImmutable($row['end_at'], $studio),
            (string) $row['service'],
            (string) $row['service_name'],
            (string) $row['first_name'],
            (string) $row['last_name'],
        ), $rows);
    }

    public function unreadContactMessages(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM contact_message WHERE is_read = 0');
    }

    /**
     * @return array{confirmed: string, cancelled: string, pending: string}
     */
    private function statuses(): array
    {
        return [
            'confirmed' => BookingStatus::CONFIRMED->value,
            'cancelled' => BookingStatus::CANCELLED->value,
            'pending' => BookingStatus::PENDING->value,
        ];
    }

    /**
     * Bornes de la période en heure locale du studio, comme booking.start_at.
     *
     * @return array{start: string, end: string}
     */
    private function studioBounds(StatsPeriod $period): array
    {
        $studio = new \DateTimeZone(self::STUDIO_TIMEZONE);

        return [
            'start' => $period->start()->setTimezone($studio)->format(self::DATETIME),
            'end' => $period->end()->setTimezone($studio)->format(self::DATETIME),
        ];
    }
}
