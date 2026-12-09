<?php

namespace App\User\Application\Exception;

/**
 * Renvoi d'une invitation dont l'e-mail n'a pas pu partir (503) : le nouveau jeton est enregistré (l'ancien est
 * invalidé), l'admin peut retenter le renvoi.
 */
final class InvitationNotSentException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('L\'e-mail d\'invitation n\'a pas pu être envoyé. Réessayez dans quelques instants.');
    }
}
