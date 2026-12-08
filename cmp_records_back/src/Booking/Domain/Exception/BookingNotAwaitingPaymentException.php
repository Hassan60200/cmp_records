<?php

namespace App\Booking\Domain\Exception;

/**
 * La réservation n'attend pas (ou plus) d'acompte : elle n'est pas en statut PENDING.
 */
final class BookingNotAwaitingPaymentException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Cette réservation n\'attend pas de paiement.');
    }
}
