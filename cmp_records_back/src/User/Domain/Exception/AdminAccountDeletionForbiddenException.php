<?php

namespace App\User\Domain\Exception;

/**
 * Un compte administrateur ne se supprime pas depuis l'espace client (évite de perdre le dernier accès
 * à l'administration par erreur) : il doit d'abord perdre son rôle.
 */
final class AdminAccountDeletionForbiddenException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Un compte administrateur ne peut pas être supprimé depuis l\'espace client.');
    }
}
