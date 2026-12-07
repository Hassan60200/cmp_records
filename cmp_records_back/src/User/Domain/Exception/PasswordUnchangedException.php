<?php

namespace App\User\Domain\Exception;

final class PasswordUnchangedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Le nouveau mot de passe doit être différent du mot de passe actuel.');
    }
}
