<?php

namespace App\Booking\Domain\Exception;

/**
 * Saisie manuelle d'une réservation pour un client inexistant ou dont le compte a été supprimé (anonymisé) : 404.
 */
final class BookingCustomerNotFoundException extends \DomainException
{
    public function __construct(int $customerId)
    {
        parent::__construct(sprintf('Client #%d introuvable (compte inexistant ou supprimé).', $customerId));
    }
}
