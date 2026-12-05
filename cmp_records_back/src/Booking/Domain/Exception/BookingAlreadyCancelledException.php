<?php

namespace App\Booking\Domain\Exception;

/**
 * Transition interdite : une réservation annulée ne peut pas être annulée une seconde fois.
 */
final class BookingAlreadyCancelledException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This booking has already been cancelled.');
    }
}
