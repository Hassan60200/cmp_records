<?php

namespace App\Contact\Infrastructure\Persistence\Doctrine;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use App\Contact\Domain\ValueObject\SenderEmail;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class DoctrineContactMessageRepository implements ContactMessageRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(ContactMessage $message): void
    {
        $this->em->persist($message);
        $this->em->flush();
    }

    public function findById(Uuid $id): ?ContactMessage
    {
        return $this->em->find(ContactMessage::class, $id);
    }

    public function findAllNewestFirst(): array
    {
        return $this->em->getRepository(ContactMessage::class)->findBy([], ['createdAt' => 'DESC']);
    }

    public function findBySenderEmail(SenderEmail $email): array
    {
        // SenderEmail est déjà en minuscules ; LOWER() couvre une adresse enregistrée avec des majuscules
        // (saisie avant la normalisation ou insérée à la main), quelle que soit la collation de la colonne.
        return $this->em->createQueryBuilder()
            ->select('m')
            ->from(ContactMessage::class, 'm')
            ->where('LOWER(m.email) = :email')
            ->setParameter('email', $email->toString())
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function remove(ContactMessage $message): void
    {
        $this->em->remove($message);
        $this->em->flush();
    }
}
