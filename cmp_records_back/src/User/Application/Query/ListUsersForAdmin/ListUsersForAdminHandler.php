<?php

namespace App\User\Application\Query\ListUsersForAdmin;

use App\User\Application\ReadModel\AdminUserList\AdminUserListReadModelInterface;
use App\User\Application\ReadModel\AdminUserList\AdminUserView;

/**
 * Liste des utilisateurs de l'administration (GET /admin/users) : profil, date d'inscription et nombre de
 * réservations, lus en une requête (aucun agrégat chargé). Comptes supprimés (anonymisés) exclus.
 */
final class ListUsersForAdminHandler
{
    public function __construct(
        private readonly AdminUserListReadModelInterface $readModel,
    ) {}

    /**
     * @return list<AdminUserView>
     */
    public function __invoke(ListUsersForAdminQuery $query): array
    {
        return $this->readModel->listActiveUsers();
    }
}
