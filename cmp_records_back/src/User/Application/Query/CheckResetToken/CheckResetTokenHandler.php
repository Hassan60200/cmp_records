<?php

namespace App\User\Application\Query\CheckResetToken;

use App\User\Domain\Repository\UserRepositoryInterface;

final class CheckResetTokenHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function __invoke(CheckResetTokenQuery $query): bool
    {
        if ('' === $query->token) {
            return false;
        }

        $user = $this->users->findByResetToken($query->token);

        return null !== $user && $user->isResetTokenValid($query->token, new \DateTimeImmutable());
    }
}
