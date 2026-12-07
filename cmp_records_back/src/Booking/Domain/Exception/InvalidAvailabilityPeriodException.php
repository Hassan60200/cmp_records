<?php

namespace App\Booking\Domain\Exception;

/**
 * Période de disponibilités demandée invalide (début après la fin, plus de 3 mois).
 */
final class InvalidAvailabilityPeriodException extends \DomainException
{
}
