<?php

namespace App\Booking\Domain\Exception;

final class ServiceNotFoundException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Service introuvable.');
    }
}
