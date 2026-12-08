<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Enum\PaymentStatus;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrinePaymentRepository implements PaymentRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(Payment $payment): void
    {
        $this->em->persist($payment);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Payment
    {
        return $this->em->getRepository(Payment::class)->findOneBy(['id' => $id]);
    }

    public function findByBookingId(Uuid $bookingId): ?Payment
    {
        return $this->em->getRepository(Payment::class)->findOneBy(['bookingId' => $bookingId]);
    }

    public function findByCheckoutSessionId(string $sessionId): ?Payment
    {
        return $this->em->getRepository(Payment::class)->findOneBy(['checkoutSessionId' => $sessionId]);
    }

    public function findPendingExpiredBefore(\DateTimeImmutable $before): array
    {
        // expires_at est une heure murale du studio : $before (heure du studio) est écrit tel quel, sans conversion
        return $this->em->createQueryBuilder()
            ->select('p')
            ->from(Payment::class, 'p')
            ->where('p.status = :pending')
            ->andWhere('p.expiresAt <= :before')
            ->setParameter('pending', PaymentStatus::PENDING->value)
            ->setParameter('before', $before, 'datetime_immutable')
            ->orderBy('p.expiresAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
