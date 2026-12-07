<?php

namespace App\Booking\Infrastructure\Persistence\Doctrine\Type;

use App\Booking\Domain\ValueObject\TimeOfDay;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

/**
 * Colonne VARCHAR(5) "HH:MM" <-> value object TimeOfDay. Pas de type TIME : il ne sait pas représenter
 * 24:00 (fermeture à minuit).
 */
final class TimeOfDayType extends StringType
{
    public const NAME = 'time_of_day';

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

    public function getName(): string
    {
        return self::NAME;
    }
}
