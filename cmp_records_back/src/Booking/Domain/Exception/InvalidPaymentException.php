<?php

namespace App\Booking\Domain\Exception;

/**
 * Transition de paiement impossible ou paramètre d'acompte invalide (erreur de programmation ou de configuration).
 */
final class InvalidPaymentException extends \DomainException
{
}
