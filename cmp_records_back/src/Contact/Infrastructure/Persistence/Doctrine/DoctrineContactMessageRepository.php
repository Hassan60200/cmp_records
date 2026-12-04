<?php

namespace App\Contact\Infrastructure\Persistence\Doctrine;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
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
}
