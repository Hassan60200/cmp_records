<?php

namespace App\Booking\Application\Command\SendBookingReminders;

/**
 * Bilan d'un envoi de rappels.
 * - $due : réservations de demain sans rappel envoyé au moment du passage ;
 * - $sent : rappels envoyés (et enregistrés) ; toujours 0 en simulation ;
 * - $failed : envois en échec, retentés au prochain passage.
 */
final class BookingRemindersReport
{
    /**
     * @param list<int> $dueNumbers numéros des réservations concernées
     */
    public function __construct(
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        public readonly int $due,
        public readonly int $sent,
        public readonly int $failed,
        public readonly bool $dryRun,
        public readonly array $dueNumbers = [],
    ) {}
}
