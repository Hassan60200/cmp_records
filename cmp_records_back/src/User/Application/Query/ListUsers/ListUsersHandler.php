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
        // Les comptes supprimés (anonymisés) ne sont plus listés ; leurs réservations passées restent visibles
        // dans la liste admin des réservations, au nom de « Compte supprimé »
        return array_values(array_map(
            UserView::fromUser(...),
            array_filter($this->users->findAll(), static fn ($user): bool => !$user->isDeleted()),
        ));
    }
}
