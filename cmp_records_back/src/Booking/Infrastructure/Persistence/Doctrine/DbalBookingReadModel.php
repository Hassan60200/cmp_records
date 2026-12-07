<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Application\ReadModel\CustomerView;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Uid\Uuid;

/**
 * Lectures en SQL direct (DBAL) : pas d'hydratation de l'agrégat pour de l'affichage.
 */
final class DbalBookingReadModel implements BookingReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findByNumber(int $number): ?BookingView
    {
        $row = $this->select()
            ->where('b.id = :number')
            ->setParameter('number', $number, Types::INTEGER)
            ->fetchAssociative();

        return false === $row ? null : $this->toView($row);
    }

    public function findByCustomer(UserId $userId): array
    {
        $rows = $this->select()
            ->where('b.user_id = :userId')
            ->setParameter('userId', $userId->toInt(), Types::INTEGER)
            ->orderBy('b.id', 'ASC')
            ->fetchAllAssociative();

        return array_map($this->toView(...), $rows);
    }

    public function findAllWithCustomer(): array
    {
        $rows = $this->select()
            ->addSelect('u.first_name AS customer_first_name', 'u.last_name AS customer_last_name', 'u.email AS customer_email')
            ->innerJoin('b', 'users', 'u', 'u.id = b.user_id')
            ->orderBy('b.id', 'ASC')
            ->fetchAllAssociative();

        return array_map($this->toView(...), $rows);
    }

    public function findBusySlots(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->connection->createQueryBuilder()
            ->select('b.start_at', 'b.end_at')
            ->from('booking', 'b')
            ->where('b.start_at < :to')
            ->andWhere('b.end_at > :from')
            // Une réservation annulée libère son créneau
            ->andWhere('b.status <> :cancelled')
            ->setParameter('cancelled', BookingStatus::CANCELLED->value)
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('to', $to, Types::DATETIME_IMMUTABLE)
            ->orderBy('b.start_at', 'ASC')
            ->fetchAllAssociative();

        return array_map(
            static fn (array $row): TimeSlot => TimeSlot::create(
                new \DateTimeImmutable($row['start_at']),
                new \DateTimeImmutable($row['end_at']),
            ),
            $rows,
        );
    }

    public function findConfirmedOverlapping(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->select()
            ->addSelect('u.first_name AS customer_first_name', 'u.last_name AS customer_last_name', 'u.email AS customer_email')
            ->innerJoin('b', 'users', 'u', 'u.id = b.user_id')
            ->where('b.start_at < :to')
            ->andWhere('b.end_at > :from')
            ->andWhere('b.status = :confirmed')
            ->setParameter('confirmed', BookingStatus::CONFIRMED->value)
            // Heures murales du studio : DBAL écrit "Y-m-d H:i:s" de l'objet, sans conversion de fuseau
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('to', $to, Types::DATETIME_IMMUTABLE)
            ->orderBy('b.start_at', 'ASC')
            ->addOrderBy('b.id', 'ASC')
            ->fetchAllAssociative();

        return array_map($this->toView(...), $rows);
    }

    public function customerExists(UserId $userId): bool
    {
        return false !== $this->connection->createQueryBuilder()
            ->select('1')
            ->from('users', 'u')
            ->where('u.id = :id')
            ->setParameter('id', $userId->toInt(), Types::INTEGER)
            ->fetchOne();
    }

    private function select(): QueryBuilder
    {
        return $this->connection->createQueryBuilder()
            ->select('b.id', 'b.uuid', 'b.user_id', 'b.start_at', 'b.end_at', 'b.total_time', 'b.service', 'b.created_at', 'b.updated_at', 'b.status', 'b.cancelled_at')
            ->from('booking', 'b');
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toView(array $row): BookingView
    {
        $customer = null;
        if (\array_key_exists('customer_email', $row)) {
            $customer = new CustomerView(
                (int) $row['user_id'],
                (string) $row['customer_first_name'],
                (string) $row['customer_last_name'],
                (string) $row['customer_email'],
            );
        }

        return new BookingView(
            id: Uuid::fromBinary($row['uuid']),
            number: (int) $row['id'],
            userId: (int) $row['user_id'],
            startAt: new \DateTimeImmutable($row['start_at']),
            endAt: new \DateTimeImmutable($row['end_at']),
            totalTime: (string) $row['total_time'],
            service: ServiceType::from($row['service']),
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: null === $row['updated_at'] ? null : new \DateTimeImmutable($row['updated_at']),
            status: BookingStatus::from($row['status']),
            cancelledAt: null === $row['cancelled_at'] ? null : new \DateTimeImmutable($row['cancelled_at']),
            customer: $customer,
        );
    }
}
