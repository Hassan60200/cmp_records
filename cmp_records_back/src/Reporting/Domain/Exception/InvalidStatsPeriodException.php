<?php

namespace App\Reporting\Domain\Exception;

/**
 * Période de statistiques invalide (début après la fin, plage de plus d'un an). Traduite en 400.
 */
final class InvalidStatsPeriodException extends \DomainException
{
}
