<?php

namespace App\Booking\Domain\Exception;

final class BookingNotFoundException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Booking not found.');
    }
}
