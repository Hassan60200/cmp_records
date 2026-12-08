<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Service;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineServiceRepository implements ServiceRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(Service $service): void
    {
        $this->em->persist($service);
        $this->em->flush();
    }

    public function remove(Service $service): void
    {
        $this->em->remove($service);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?Service
    {
        return $this->em->find(Service::class, $id);
    }

    public function findBySlug(string $slug): ?Service
    {
        return $this->em->getRepository(Service::class)->findOneBy(['slug' => $slug]);
    }

    public function hasBookings(Uuid $serviceId): bool
    {
        return null !== $this->em->createQueryBuilder()
            ->select('b.number')
            ->from(Booking::class, 'b')
            ->where('b.serviceId = :serviceId')
            ->setParameter('serviceId', $serviceId, 'uuid')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function maxDisplayOrder(): int
    {
        return (int) $this->em->createQueryBuilder()
            ->select('MAX(s.displayOrder)')
            ->from(Service::class, 's')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
