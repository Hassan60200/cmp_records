<?php

namespace App\Booking\Infrastructure\Http;

use App\Booking\Application\ReadModel\OpeningDayView;
use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Infrastructure\Clock\StudioClock;

/**
 * Lecture / écriture JSON partagée par les routes d'horaires et de fermetures du studio.
 * Dates et heures en heure murale du studio (Europe/Paris), sans fuseau, comme pour les réservations.
 */
final class AvailabilityJson
{
    /** Même format que les créneaux de réservation (POST /api/bookings, GET /api/booking/slots). */
    public const DATETIME_FORMAT = 'Y-m-d\TH:i:s';

    private function __construct() {}

    /**
     * "AAAA-MM-JJ" strict (dates inexistantes refusées : 2026-02-30), à 00:00 heure de Paris ; null si invalide.
     */
    public static function parseDay(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone(StudioClock::TIMEZONE));

        return false !== $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    /**
     * "AAAA-MM-JJTHH:mm:ss" strict, heure de Paris ; null si invalide.
     */
    public static function parseDateTime(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!'.self::DATETIME_FORMAT, $value, new \DateTimeZone(StudioClock::TIMEZONE));

        return false !== $date && $date->format(self::DATETIME_FORMAT) === $value ? $date : null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function openingDay(OpeningDayView $day): array
    {
        return [
            'dayOfWeek' => $day->day->value,
            'day' => $day->day->label(),
            'open' => $day->open,
            'opensAt' => $day->opensAt,
            'closesAt' => $day->closesAt,
        ];
    }

    /**
     * Vue admin d'une fermeture (avec id et commentaire).
     *
     * @return array<string, mixed>
     */
    public static function closure(StudioClosureView $closure): array
    {
        return [
            'id' => $closure->id->toRfc4122(),
            'startAt' => $closure->startAt->format(self::DATETIME_FORMAT),
            'endAt' => $closure->endAt->format(self::DATETIME_FORMAT),
            'allDay' => $closure->allDay,
            // Journées entières : premier et dernier jour inclus, tels que saisis
            'startDate' => $closure->allDay ? $closure->startAt->format('Y-m-d') : null,
            'endDate' => $closure->allDay ? $closure->lastDay()->format('Y-m-d') : null,
            'reason' => $closure->reason->value,
            'reasonLabel' => $closure->reason->label(),
            'comment' => $closure->comment,
            'createdAt' => $closure->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}
