<?php

namespace App\Booking\Domain\Exception;

/**
 * Horaires d'ouverture incohérents (heure invalide, fermeture avant ouverture, hors grille, semaine incomplète).
 */
final class InvalidOpeningHoursException extends \DomainException
{
}
