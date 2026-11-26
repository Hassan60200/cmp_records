<?php

namespace App\User\Infrastructure\ApiPlatform\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\DeleteUser\DeleteUserCommand;
use App\User\Application\Command\DeleteUser\DeleteUserHandler;
use App\User\Infrastructure\ApiPlatform\Resource\UserResource;

/**
 * @implements ProcessorInterface<UserResource, null>
 */
final class DeleteUserProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly DeleteUserHandler $deleteUser,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        \assert($data instanceof UserResource);

        ($this->deleteUser)(new DeleteUserCommand(UserId::fromInt($data->id)));

        return null;
    }
}
