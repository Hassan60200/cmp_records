<?php

namespace App\User\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Query\GetUser\GetUserHandler;
use App\User\Application\Query\GetUser\GetUserQuery;
use App\User\Application\Query\ListUsers\ListUsersHandler;
use App\User\Application\Query\ListUsers\ListUsersQuery;
use App\User\Infrastructure\ApiPlatform\Resource\UserResource;

/**
 * @implements ProviderInterface<UserResource>
 */
final class UserProvider implements ProviderInterface
{
    public function __construct(
        private readonly GetUserHandler $getUser,
        private readonly ListUsersHandler $listUsers,
    ) {}

    /**
     * @return UserResource|list<UserResource>|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(UserResource::fromView(...), ($this->listUsers)(new ListUsersQuery()));
        }

        $id = filter_var($uriVariables['id'] ?? null, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (false === $id) {
            return null;
        }

        $view = ($this->getUser)(new GetUserQuery(UserId::fromInt($id)));

        return null === $view ? null : UserResource::fromView($view);
    }
}
