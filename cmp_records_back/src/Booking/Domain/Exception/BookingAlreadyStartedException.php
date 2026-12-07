<?php

namespace App\Booking\Domain\Exception;

/**
 * La séance a déjà commencé (ou est passée) : elle fait partie de l'historique et n'est plus annulée
 * lors de la suppression du compte du client.
 */
final class BookingAlreadyStartedException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Cette séance a déjà commencé.');
    }
}
