<?php

namespace App\Booking\Domain\Exception;

/**
 * Période de planning demandée invalide (début après la fin, plus de 62 jours) : 400.
 */
final class InvalidPlanningPeriodException extends \DomainException
{
}
