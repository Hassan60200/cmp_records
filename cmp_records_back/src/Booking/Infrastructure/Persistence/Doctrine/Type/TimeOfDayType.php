<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine\Type;

use App\Booking\Domain\ValueObject\TimeOfDay;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Colonne VARCHAR(5) "HH:MM" <-> value object TimeOfDay. Pas de type TIME : il ne sait pas représenter
 * 24:00 (fermeture à minuit).
 *
 * Étend Type et non StringType : depuis DBAL 4, les types natifs typent le retour de convertToPHPValue().
 */
final class TimeOfDayType extends Type
{
    public const NAME = 'time_of_day';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function convertToPHPValue($value, AbstractPlatform $platform): ?TimeOfDay
    {
        if (null === $value || $value instanceof TimeOfDay) {
            return $value;
        }

        return TimeOfDay::fromString((string) $value);
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        return $value instanceof TimeOfDay ? $value->toString() : (string) $value;
    }
}
