<?php

namespace App\User\Domain\Exception;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Création d'un compte par le studio avec l'adresse d'un compte existant (non supprimé) : 409 avec l'id du compte
 * existant. Réservée aux routes admin (l'inscription publique garde EmailAlreadyUsedException, 400, sans id).
 */
final class EmailAlreadyRegisteredException extends \DomainException
{
    public function __construct(public readonly UserId $existingUserId)
    {
        parent::__construct('Un compte existe déjà avec cette adresse e-mail.');
    }
}
