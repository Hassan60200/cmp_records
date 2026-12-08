<?php

namespace App\Booking\Domain\ValueObject;

/**
 * Les heures de séance, d'ouverture et de fermeture sont des heures **murales** du studio (Europe/Paris) :
 * saisies sans fuseau par le front, stockées sans fuseau en base et relues telles quelles.
 * Pour les comparer sans dépendre du fuseau porté par chaque objet PHP (Europe/Paris côté contrôleur,
 * fuseau PHP par défaut côté Doctrine), on les ramène à la même heure murale dans un fuseau sans
 * changement d'heure (UTC) : 10:00 reste 10:00, et les calculs (jour suivant, minuit) ne subissent ni
 * heure sautée ni heure répétée.
 */
final class StudioWallClock
{
    private function __construct() {}

    public static function normalize(\DateTimeImmutable $dateTime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($dateTime->format('Y-m-d H:i:s'), new \DateTimeZone('UTC'));
    }
}
