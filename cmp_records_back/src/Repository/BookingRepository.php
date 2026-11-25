<?php

namespace App\Repository;

use App\Entity\Booking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }


    /**
     * @return Booking[]
     */
    public function getAdminBookings(): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('u')
            ->leftJoin('b.user', 'u')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vrai si [start, end[ chevauche une réservation existante
     * (deux créneaux se chevauchent si a.start < b.end ET b.start < a.end).
     */
    public function hasOverlap(\DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.startAt < :end')
            ->andWhere('b.endAt > :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    /**
     * Créneaux occupés, sans aucune donnée client, pour le calendrier.
     *
     * @return array<int, array{startAt: \DateTimeImmutable, endAt: \DateTimeImmutable}>
     */
    public function findBusySlots(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->createQueryBuilder('b')
            ->select('b.startAt', 'b.endAt')
            ->where('b.startAt < :to')
            ->andWhere('b.endAt > :from')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('b.startAt', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }
}
