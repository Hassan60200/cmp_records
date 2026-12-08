<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine;

use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineStudioClosureRepository implements StudioClosureRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(StudioClosure $closure): void
    {
        $this->em->persist($closure);
        $this->em->flush();
    }

    public function remove(StudioClosure $closure): void
    {
        $this->em->remove($closure);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?StudioClosure
    {
        return $this->em->find(StudioClosure::class, $id);
    }

    public function findOverlapping(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        // Heures murales du studio : les dates sont écrites "Y-m-d H:i:s" sans conversion de fuseau
        return $this->em->createQueryBuilder()
            ->select('c')
            ->from(StudioClosure::class, 'c')
            ->where('c.startAt < :end')
            ->andWhere('c.endAt > :start')
            ->setParameter('start', $start, 'datetime_immutable')
            ->setParameter('end', $end, 'datetime_immutable')
            ->orderBy('c.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAll(): array
    {
        return $this->em->getRepository(StudioClosure::class)->findBy([], ['startAt' => 'ASC']);
    }
}
