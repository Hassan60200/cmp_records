<?php

namespace App\User\Application\Query\ListUsers;

use App\User\Application\ReadModel\UserView;
use App\User\Domain\Repository\UserRepositoryInterface;

final class ListUsersHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @return list<UserView>
     */
    public function __invoke(ListUsersQuery $query): array
    {
        return array_map(UserView::fromUser(...), $this->users->findAll());
    }
}
