<?php

namespace App\User\Domain\Exception;

/**
 * Opération sur un compte supprimé (anonymisé) : il n'existe plus pour personne.
 */
final class AccountDeletedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Ce compte a été supprimé.');
    }
}
