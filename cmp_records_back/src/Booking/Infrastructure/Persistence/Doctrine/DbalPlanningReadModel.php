<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\ReadModel\Planning\PlanningBookingView;
use App\Booking\Application\ReadModel\Planning\PlanningCustomerView;
use App\Booking\Application\ReadModel\Planning\PlanningDepositView;
use App\Booking\Application\ReadModel\Planning\PlanningReadModelInterface;
use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Domain\Enum\BookingOrigin;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Domain\Enum\PaymentStatus;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Uid\Uuid;

/**
 * Planning admin en SQL direct : une requête pour les réservations (jointures service, users, payment : pas de N+1),
 * une pour les fermetures. Heures murales du studio lues et comparées telles quelles (DBAL écrit "Y-m-d H:i:s").
 */
final class DbalPlanningReadModel implements PlanningReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findBookings(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->select()
            ->where('b.start_at < :to')
            ->andWhere('b.end_at > :from')
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('to', $to, Types::DATETIME_IMMUTABLE)
            ->orderBy('b.start_at', 'ASC')
            ->addOrderBy('b.id', 'ASC')
            ->fetchAllAssociative();

        return array_map($this->toView(...), array_values($rows));
    }

    public function findBooking(int $number): ?PlanningBookingView
    {
        $row = $this->select()
            ->where('b.id = :number')
            ->setParameter('number', $number, Types::INTEGER)
            ->fetchAssociative();

        return false === $row ? null : $this->toView($row);
    }

    public function findClosures(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->connection->createQueryBuilder()
            ->select('c.id', 'c.start_at', 'c.end_at', 'c.all_day', 'c.reason', 'c.comment', 'c.created_at')
            ->from('studio_closure', 'c')
            ->where('c.start_at < :to')
            ->andWhere('c.end_at > :from')
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('to', $to, Types::DATETIME_IMMUTABLE)
            ->orderBy('c.start_at', 'ASC')
            ->fetchAllAssociative();

        return array_map(static fn (array $row): StudioClosureView => new StudioClosureView(
            Uuid::fromBinary($row['id']),
            new \DateTimeImmutable($row['start_at']),
            new \DateTimeImmutable($row['end_at']),
            (bool) $row['all_day'],
            ClosureReason::from($row['reason']),
            null === $row['comment'] ? null : (string) $row['comment'],
            new \DateTimeImmutable($row['created_at']),
        ), array_values($rows));
    }

    private function select(): QueryBuilder
    {
        return $this->connection->createQueryBuilder()
            ->select('b.id', 'b.start_at', 'b.end_at', 'b.status', 'b.origin', 'b.internal_note', 'b.price_cents', 'b.created_at')
            ->addSelect('TIMESTAMPDIFF(MINUTE, b.start_at, b.end_at) AS duration_minutes')
            ->addSelect('s.slug AS service_slug', 's.name AS service_name', 's.color AS service_color')
            ->addSelect('u.id AS customer_id', 'u.first_name', 'u.last_name', 'u.email', 'u.cell_phone', 'u.deleted_at')
            ->addSelect('p.status AS payment_status', 'p.amount_cents AS payment_amount_cents')
            ->from('booking', 'b')
            ->innerJoin('b', 'service', 's', 's.id = b.service_id')
            ->innerJoin('b', 'users', 'u', 'u.id = b.user_id')
            // Un paiement au plus par réservation (payment.booking_id unique)
            ->leftJoin('b', 'payment', 'p', 'p.booking_id = b.uuid');
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toView(array $row): PlanningBookingView
    {
        return new PlanningBookingView(
            number: (int) $row['id'],
            startAt: new \DateTimeImmutable($row['start_at']),
            endAt: new \DateTimeImmutable($row['end_at']),
            durationMinutes: (int) $row['duration_minutes'],
            status: BookingStatus::from($row['status']),
            origin: BookingOrigin::from($row['origin']),
            serviceSlug: (string) $row['service_slug'],
            serviceName: (string) $row['service_name'],
            serviceColor: (string) $row['service_color'],
            priceCents: null === $row['price_cents'] ? null : (int) $row['price_cents'],
            deposit: null === $row['payment_status']
                ? null
                : PlanningDepositView::ofPayment(PaymentStatus::from($row['payment_status']), (int) $row['payment_amount_cents']),
            customer: new PlanningCustomerView(
                (int) $row['customer_id'],
                (string) $row['first_name'],
                (string) $row['last_name'],
                (string) $row['email'],
                (string) $row['cell_phone'],
                null !== $row['deleted_at'],
            ),
            internalNote: null === $row['internal_note'] ? null : (string) $row['internal_note'],
            createdAt: new \DateTimeImmutable($row['created_at']),
        );
    }
}
