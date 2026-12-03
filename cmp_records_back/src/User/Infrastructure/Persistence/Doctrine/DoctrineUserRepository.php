<?php

namespace App\User\Infrastructure\Persistence\Doctrine;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\ResetTokenHash;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;

final class DoctrineUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {}

    public function save(User $user): void
    {
        $this->em->persist($user);
        $this->em->flush();
    }

    public function remove(User $user): void
    {
        $this->em->remove($user);
        $this->em->flush();
    }

    public function findById(UserId $id): ?User
    {
        return $this->em->find(User::class, $id->toInt());
    }

    public function findByEmail(Email $email): ?User
    {
        return $this->repository()->findOneBy(['email' => $email->toString()]);
    }

    public function findByResetTokenHash(ResetTokenHash $hash): ?User
    {
        return $this->repository()->findOneBy(['resetTokenHash' => $hash->toString()]);
    }

    public function findAll(): array
    {
        return $this->repository()->findBy([], ['id' => 'ASC']);
    }

    /**
     * @return EntityRepository<User>
     */
    private function repository(): EntityRepository
    {
        return $this->em->getRepository(User::class);
    }
}
