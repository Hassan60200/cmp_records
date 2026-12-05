<?php

namespace App\Booking\Domain\Exception;

/**
 * Le client tente d'agir sur la réservation d'un autre client.
 */
final class BookingNotOwnedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This booking belongs to another customer.');
    }
}
