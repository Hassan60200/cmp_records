<?php

namespace App\Booking\Domain\Enum;

/**
 * Motif d'une fermeture exceptionnelle du studio.
 */
enum ClosureReason: string
{
    case VACATION = 'vacation';
    case PUBLIC_HOLIDAY = 'public_holiday';
    case MAINTENANCE = 'maintenance';
    case PRIVATE_EVENT = 'private_event';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::VACATION => 'Congés',
            self::PUBLIC_HOLIDAY => 'Jour férié',
            self::MAINTENANCE => 'Maintenance',
            self::PRIVATE_EVENT => 'Événement privé',
            self::OTHER => 'Autre',
        };
    }
}
