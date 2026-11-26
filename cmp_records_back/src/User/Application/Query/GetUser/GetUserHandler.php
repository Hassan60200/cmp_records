<?php

namespace App\User\Application\Query\GetUser;

use App\User\Application\ReadModel\UserView;
use App\User\Domain\Repository\UserRepositoryInterface;

final class GetUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function __invoke(GetUserQuery $query): ?UserView
    {
        $user = $this->users->findById($query->userId);

        return null === $user ? null : UserView::fromUser($user);
    }
}
