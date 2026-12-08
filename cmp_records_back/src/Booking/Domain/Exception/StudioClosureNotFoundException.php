<?php

namespace App\Booking\Domain\Exception;

final class StudioClosureNotFoundException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Fermeture introuvable.');
    }
}
