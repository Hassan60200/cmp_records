<?php

namespace App\User\Application\ReadModel\PersonalData;

/**
 * Réservation exportée. Service et statut restent les codes enregistrés ("recording", "cancelled"…) :
 * le contexte User ne dépend pas des enums du contexte Booking.
 */
final class ExportedBooking
{
    public function __construct(
        public readonly int $number,
        public readonly string $service,
        /** Heure murale du studio (Europe/Paris). */
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly string $totalTime,
        public readonly string $status,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $updatedAt,
        public readonly ?\DateTimeImmutable $cancelledAt,
        public readonly ?\DateTimeImmutable $reminderSentAt,
    ) {}
}
