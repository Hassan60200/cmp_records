<?php

namespace App\User\Domain\Exception;

/**
 * Invitation demandée pour un compte dont le mot de passe est déjà défini (409).
 */
final class InvitationNotPendingException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Le mot de passe de ce compte est déjà défini : aucune invitation n\'est en attente.');
    }
}
