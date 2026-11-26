<?php

namespace App\User\Domain\Exception;

final class EmailAlreadyUsedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('L\'adresse e-mail est déjà utilisée.');
    }
}
