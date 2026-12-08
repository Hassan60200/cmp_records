<?php

namespace App\Booking\Domain\Exception;

use App\Booking\Domain\ValueObject\MinimumDuration;

/**
 * Réservation refusée à cause du service : inconnu, désactivé ou séance plus courte que sa durée minimale.
 * Messages destinés au client.
 */
final class ServiceNotBookableException extends \DomainException
{
    public static function unknown(string $reference): self
    {
        return new self(sprintf('Service inconnu : "%s".', $reference));
    }

    public static function inactive(string $serviceName): self
    {
        return new self(sprintf('Le service « %s » n\'est plus proposé à la réservation.', $serviceName));
    }

    public static function tooShort(string $serviceName, MinimumDuration $minimum, int $requestedMinutes): self
    {
        return new self(sprintf(
            'La durée minimale d\'une séance « %s » est de %s (séance demandée : %s).',
            $serviceName,
            $minimum->label(),
            MinimumDuration::formatMinutes($requestedMinutes),
        ));
    }
}
