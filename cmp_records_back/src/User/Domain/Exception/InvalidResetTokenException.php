<?php

namespace App\User\Domain\Exception;

final class InvalidResetTokenException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Token invalide ou expiré');
    }
}
