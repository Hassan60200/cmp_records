<?php

namespace App\Booking\Application\Exception;

/**
 * Le verrou de réservation n'a pas été obtenu dans le délai (forte concurrence) : la demande peut être retentée.
 */
final class BookingSlotLockUnavailableException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Booking lock could not be acquired in time.');
    }
}
