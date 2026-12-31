<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Application\ReadModel\BookingPaymentView;
use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Application\ReadModel\BusySlotView;
use App\Booking\Application\ReadModel\CustomerView;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\PaymentStatus;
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

        return array_map($this->toView(...), array_values($rows));
    }

    public function findAllWithCustomer(): array
    {
        $rows = $this->select()
            ->addSelect('u.first_name AS customer_first_name', 'u.last_name AS customer_last_name', 'u.email AS customer_email')
            ->innerJoin('b', 'users', 'u', 'u.id = b.user_id')
            ->orderBy('b.id', 'ASC')
            ->fetchAllAssociative();

        return array_map($this->toView(...), array_values($rows));
    }

    public function findBusySlots(\DateTimeImmutable $from, \DateTimeImmutable $to, ?UserId $viewer = null): array
    {
        $rows = $this->connection->createQueryBuilder()
            // "mine" calculé en SQL : booking.user_id n'est jamais lu, seul le booléen sort de la base.
            // Visiteur anonyme : :viewer = 0, aucun utilisateur n'a cet id (UserId > 0)
            ->select('b.start_at', 'b.end_at', 's.slug AS service_slug', 's.color AS service_color', 'CASE WHEN b.user_id = :viewer THEN 1 ELSE 0 END AS mine')
            ->from('booking', 'b')
            ->innerJoin('b', 'service', 's', 's.id = b.service_id')
            ->where('b.start_at < :to')
            ->andWhere('b.end_at > :from')
            // Une réservation annulée libère son créneau
            ->andWhere('b.status <> :cancelled')
            ->setParameter('cancelled', BookingStatus::CANCELLED->value)
            ->setParameter('from', $from, Types::DATETIME_IMMUTABLE)
            ->setParameter('to', $to, Types::DATETIME_IMMUTABLE)
            ->setParameter('viewer', $viewer?->toInt() ?? 0, Types::INTEGER)
            ->orderBy('b.start_at', 'ASC')
            ->fetchAllAssociative();

        return array_map(
            static fn (array $row): BusySlotView => new BusySlotView(
                TimeSlot::create(
                    new \DateTimeImmutable($row['start_at']),
                    new \DateTimeImmutable($row['end_at']),
                ),
                (string) $row['service_slug'],
                (string) $row['service_color'],
                1 === (int) $row['mine'],
            ),
            array_values($rows),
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

        return array_map($this->toView(...), array_values($rows));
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
            ->select('b.id', 'b.uuid', 'b.user_id', 'b.start_at', 'b.end_at', 'b.total_time', 'b.created_at', 'b.updated_at', 'b.status', 'b.cancelled_at', 'b.price_cents', 'b.hourly_price_cents')
            ->addSelect('s.slug AS service_slug', 's.name AS service_name')
            ->addSelect('p.status AS payment_status', 'p.amount_cents AS payment_amount_cents', 'p.expires_at AS payment_expires_at')
            ->addSelect('p.paid_at AS payment_paid_at', 'p.refunded_at AS payment_refunded_at', 'p.checkout_url AS payment_checkout_url')
            ->from('booking', 'b')
            ->innerJoin('b', 'service', 's', 's.id = b.service_id')
            // Un paiement au plus par réservation (payment.booking_id unique)
            ->leftJoin('b', 'payment', 'p', 'p.booking_id = b.uuid');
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
            serviceSlug: (string) $row['service_slug'],
            serviceName: (string) $row['service_name'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: null === $row['updated_at'] ? null : new \DateTimeImmutable($row['updated_at']),
            status: BookingStatus::from($row['status']),
            cancelledAt: null === $row['cancelled_at'] ? null : new \DateTimeImmutable($row['cancelled_at']),
            customer: $customer,
            priceCents: null === $row['price_cents'] ? null : (int) $row['price_cents'],
            hourlyPriceCents: null === $row['hourly_price_cents'] ? null : (int) $row['hourly_price_cents'],
            payment: $this->toPaymentView($row),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toPaymentView(array $row): ?BookingPaymentView
    {
        if (null === $row['payment_status']) {
            return null;
        }

        return new BookingPaymentView(
            status: PaymentStatus::from($row['payment_status']),
            amountCents: (int) $row['payment_amount_cents'],
            expiresAt: new \DateTimeImmutable($row['payment_expires_at']),
            paidAt: null === $row['payment_paid_at'] ? null : new \DateTimeImmutable($row['payment_paid_at']),
            refundedAt: null === $row['payment_refunded_at'] ? null : new \DateTimeImmutable($row['payment_refunded_at']),
            checkoutUrl: null === $row['payment_checkout_url'] ? null : (string) $row['payment_checkout_url'],
        );
    }
}
