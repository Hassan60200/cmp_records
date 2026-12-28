<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\ReadModel\ServiceReadModelInterface;
use App\Booking\Application\ReadModel\ServiceView;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Symfony\Component\Uid\Uuid;

final class DbalServiceReadModel implements ServiceReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findActive(): array
    {
        $rows = $this->select()
            ->where('s.is_active = 1')
            ->fetchAllAssociative();

        return array_map($this->toView(...), array_values($rows));
    }

    public function findAll(): array
    {
        $rows = $this->select()
            ->addSelect('(SELECT COUNT(*) FROM booking b WHERE b.service_id = s.id) AS bookings_count')
            ->fetchAllAssociative();

        return array_map($this->toView(...), array_values($rows));
    }

    public function findById(Uuid $id): ?ServiceView
    {
        $row = $this->select()
            ->addSelect('(SELECT COUNT(*) FROM booking b WHERE b.service_id = s.id) AS bookings_count')
            ->where('s.id = :id')
            ->setParameter('id', $id->toBinary())
            ->fetchAssociative();

        return false === $row ? null : $this->toView($row);
    }

    private function select(): QueryBuilder
    {
        return $this->connection->createQueryBuilder()
            ->select('s.id', 's.slug', 's.name', 's.description', 's.hourly_price_cents', 's.min_duration_minutes', 's.is_active', 's.display_order', 's.color', 's.created_at', 's.updated_at')
            ->from('service', 's')
            ->orderBy('s.display_order', 'ASC')
            ->addOrderBy('s.name', 'ASC');
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toView(array $row): ServiceView
    {
        return new ServiceView(
            id: Uuid::fromBinary($row['id']),
            slug: (string) $row['slug'],
            name: (string) $row['name'],
            description: (string) $row['description'],
            hourlyPriceCents: null === $row['hourly_price_cents'] ? null : (int) $row['hourly_price_cents'],
            minDurationMinutes: (int) $row['min_duration_minutes'],
            active: (bool) $row['is_active'],
            displayOrder: (int) $row['display_order'],
            color: (string) $row['color'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: null === $row['updated_at'] ? null : new \DateTimeImmutable($row['updated_at']),
            bookingsCount: (int) ($row['bookings_count'] ?? 0),
        );
    }
}
