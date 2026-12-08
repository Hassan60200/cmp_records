<?php

namespace App\User\Domain\Exception;

/**
 * Le mot de passe actuel saisi pour confirmer une opération sensible (changement de mot de passe,
 * suppression du compte) est incorrect.
 */
final class InvalidCurrentPasswordException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Le mot de passe actuel est incorrect.');
    }
}
