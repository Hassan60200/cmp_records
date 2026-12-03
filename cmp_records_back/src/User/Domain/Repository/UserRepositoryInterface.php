<?php

namespace App\User\Domain\Repository;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Entity\User;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\ResetTokenHash;

interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function remove(User $user): void;

    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    /**
     * Recherche par empreinte du jeton (le jeton en clair n'est jamais stocké).
     */
    public function findByResetTokenHash(ResetTokenHash $hash): ?User;

    /**
     * @return list<User>
     */
    public function findAll(): array;
}
