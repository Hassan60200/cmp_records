<?php

namespace App\Booking\Domain\Exception;

/**
 * Note interne refusée (trop longue). Message en français destiné à l'admin (400).
 */
final class InvalidInternalNoteException extends \DomainException
{
}
