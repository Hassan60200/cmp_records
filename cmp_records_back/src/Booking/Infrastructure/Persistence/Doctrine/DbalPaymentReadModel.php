<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\ReadModel\CustomerView;
use App\Booking\Application\ReadModel\PaymentReadModelInterface;
use App\Booking\Application\ReadModel\PaymentView;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\PaymentStatus;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Liste des paiements (SQL, aucun agrégat chargé) avec la réservation, le service et le client.
 */
final class DbalPaymentReadModel implements PaymentReadModelInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findAll(?PaymentStatus $status): array
    {
        $qb = $this->connection->createQueryBuilder()
            ->select(
                'p.id', 'p.status', 'p.amount_cents', 'p.created_at', 'p.expires_at', 'p.paid_at', 'p.refunded_at', 'p.expired_at',
                'b.id AS booking_number', 'b.status AS booking_status', 'b.start_at', 'b.end_at', 'b.price_cents', 'b.user_id',
                's.slug AS service_slug', 's.name AS service_name',
                'u.first_name', 'u.last_name', 'u.email',
            )
            ->from('payment', 'p')
            ->innerJoin('p', 'booking', 'b', 'b.uuid = p.booking_id')
            ->innerJoin('b', 'service', 's', 's.id = b.service_id')
            ->innerJoin('b', 'users', 'u', 'u.id = b.user_id')
            ->orderBy('p.created_at', 'DESC')
            ->addOrderBy('b.id', 'DESC');

        if (null !== $status) {
            $qb->where('p.status = :status')->setParameter('status', $status->value);
        }

        return array_map(static fn (array $row): PaymentView => new PaymentView(
            id: Uuid::fromBinary($row['id']),
            status: PaymentStatus::from($row['status']),
            amountCents: (int) $row['amount_cents'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            expiresAt: new \DateTimeImmutable($row['expires_at']),
            paidAt: null === $row['paid_at'] ? null : new \DateTimeImmutable($row['paid_at']),
            refundedAt: null === $row['refunded_at'] ? null : new \DateTimeImmutable($row['refunded_at']),
            expiredAt: null === $row['expired_at'] ? null : new \DateTimeImmutable($row['expired_at']),
            bookingNumber: (int) $row['booking_number'],
            bookingStatus: BookingStatus::from($row['booking_status']),
            bookingStartAt: new \DateTimeImmutable($row['start_at']),
            bookingEndAt: new \DateTimeImmutable($row['end_at']),
            bookingPriceCents: null === $row['price_cents'] ? null : (int) $row['price_cents'],
            serviceSlug: (string) $row['service_slug'],
            serviceName: (string) $row['service_name'],
            customer: new CustomerView((int) $row['user_id'], (string) $row['first_name'], (string) $row['last_name'], (string) $row['email']),
        ), array_values($qb->fetchAllAssociative()));
    }
}
