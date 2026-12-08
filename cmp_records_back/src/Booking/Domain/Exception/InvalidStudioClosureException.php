<?php

namespace App\Booking\Domain\Exception;

/**
 * Fermeture exceptionnelle incohérente (fin avant début, période passée, commentaire trop long).
 */
final class InvalidStudioClosureException extends \DomainException
{
}
