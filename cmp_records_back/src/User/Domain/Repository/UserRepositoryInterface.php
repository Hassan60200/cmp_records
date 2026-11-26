<?php

namespace App\User\Domain\Repository;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Entity\User;
use App\User\Domain\ValueObject\Email;

interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function remove(User $user): void;

    public function findById(UserId $id): ?User;

    public function findByEmail(Email $email): ?User;

    public function findByResetToken(string $token): ?User;

    /**
     * @return list<User>
     */
    public function findAll(): array;
}
