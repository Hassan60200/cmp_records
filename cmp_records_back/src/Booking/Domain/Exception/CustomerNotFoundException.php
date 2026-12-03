<?php

namespace App\Booking\Domain\Exception;

/**
 * Le client (utilisateur) auquel on rattache des réservations n'existe pas.
 */
final class CustomerNotFoundException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('User not found');
    }
}
