<?php

namespace App\Booking\Domain\Exception;

final class ReminderAlreadySentException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('The reminder for this booking has already been sent.');
    }
}
