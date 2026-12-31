<?php

namespace App\User\Application\Query\GetUserForAdmin;

use App\User\Application\ReadModel\AdminUserList\AdminUserListReadModelInterface;
use App\User\Application\ReadModel\AdminUserList\AdminUserView;
use App\User\Domain\Exception\UserNotFoundException;

/**
 * Un compte sous la forme de la liste admin (réponse de la création et du renvoi d'invitation).
 */
final class GetUserForAdminHandler
{
    public function __construct(
        private readonly AdminUserListReadModelInterface $readModel,
    ) {}

    /**
     * @throws UserNotFoundException compte inconnu ou supprimé
     */
    public function __invoke(GetUserForAdminQuery $query): AdminUserView
    {
        return $this->readModel->findActiveUser($query->userId->toInt()) ?? throw new UserNotFoundException();
    }
}
