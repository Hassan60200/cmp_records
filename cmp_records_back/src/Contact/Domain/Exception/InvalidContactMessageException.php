<?php

namespace App\Contact\Domain\Exception;

/**
 * Message de contact invalide (champ vide, trop long, e-mail incorrect…). Le message est destiné à l'utilisateur.
 */
final class InvalidContactMessageException extends \DomainException
{
}
