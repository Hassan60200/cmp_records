<?php

namespace App\Booking\Domain\Exception;

final class SlotAlreadyTakenException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This time slot is already taken.');
    }
}
