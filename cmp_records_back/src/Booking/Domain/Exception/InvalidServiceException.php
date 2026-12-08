<?php

namespace App\Booking\Domain\Exception;

/**
 * Service incohérent (nom vide ou trop long, slug ou durée minimale invalide, prix hors limites…).
 * Messages destinés à l'admin.
 */
final class InvalidServiceException extends \DomainException
{
}
