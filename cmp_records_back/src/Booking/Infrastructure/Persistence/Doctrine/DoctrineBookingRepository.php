<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\UserIdType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineBookingRepository implements BookingRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(Booking $booking): void
    {
        $this->em->persist($booking);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Booking
    {
        return $this->em->getRepository(Booking::class)->findOneBy(['id' => $id]);
    }

    public function findByUser(UserId $userId): array
    {
        return $this->em->createQueryBuilder()
            ->select('b')
            ->from(Booking::class, 'b')
            ->where('b.userId = :userId')
            ->setParameter('userId', $userId, UserIdType::NAME)
            ->orderBy('b.slot.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function isSlotTaken(TimeSlot $slot): bool
    {
        // Chevauchement : existant.start < nouveau.end ET nouveau.start < existant.end ; une réservation annulée libère son créneau
        return (int) $this->em->createQueryBuilder()
            ->select('COUNT(b.number)')
            ->from(Booking::class, 'b')
            ->where('b.slot.startAt < :end')
            ->andWhere('b.slot.endAt > :start')
            ->andWhere('b.status <> :cancelled')
            ->setParameter('cancelled', BookingStatus::CANCELLED->value)
            ->setParameter('start', $slot->getStartAt(), 'datetime_immutable')
            ->setParameter('end', $slot->getEndAt(), 'datetime_immutable')
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }

    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return $this->em->createQueryBuilder()
            ->select('b')
            ->from(Booking::class, 'b')
            ->where('b.slot.startAt >= :from')
            ->andWhere('b.slot.startAt < :to')
            ->andWhere('b.reminderSentAt IS NULL')
            // Ni annulées ni en attente d'acompte : un rappel ne concerne qu'une réservation ferme
            ->andWhere('b.status = :confirmed')
            ->setParameter('confirmed', BookingStatus::CONFIRMED->value)
            ->setParameter('from', $from, 'datetime_immutable')
            ->setParameter('to', $to, 'datetime_immutable')
            ->orderBy('b.slot.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
