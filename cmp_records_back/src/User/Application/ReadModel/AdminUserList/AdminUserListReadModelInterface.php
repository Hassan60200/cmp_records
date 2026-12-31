<?php

namespace App\User\Application\ReadModel\AdminUserList;

/**
 * Lecture de la liste admin des utilisateurs dans les tables `users` et `booking` (comme le contexte Reporting
 * et PersonalDataReadModelInterface : requêtes directes, aucun agrégat chargé).
 */
interface AdminUserListReadModelInterface
{
    /**
     * Comptes non supprimés, par id croissant.
     *
     * @return list<AdminUserView>
     */
    public function listActiveUsers(): array;

    /**
     * Un compte non supprimé, sous la même forme que la liste ; null s'il est inconnu ou supprimé.
     */
    public function findActiveUser(int $id): ?AdminUserView;
}
