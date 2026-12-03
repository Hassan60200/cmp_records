<?php

namespace App\User\Application\Command\DeleteUser;

use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Repository\UserRepositoryInterface;

/**
 * Suppression d'un compte (admin). Comme avant la migration, la clé étrangère booking.user_id
 * empêche de supprimer un client qui a des réservations.
 */
final class DeleteUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function __invoke(DeleteUserCommand $command): void
    {
        $user = $this->users->findById($command->userId) ?? throw new UserNotFoundException();

        $this->users->remove($user);
    }
}
