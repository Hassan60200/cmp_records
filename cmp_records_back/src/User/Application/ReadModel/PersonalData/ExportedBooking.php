<?php

namespace App\User\Application\ReadModel\PersonalData;

/**
 * Réservation exportée. Service (slug) et statut restent les codes enregistrés ("recording", "cancelled"…) :
 * le contexte User ne dépend pas du contexte Booking ; le nom du service est lu avec.
 */
final class ExportedBooking
{
    public function __construct(
        public readonly int $number,
        public readonly string $service,
        public readonly string $serviceLabel,
        /** Prix figé de la séance (centimes TTC) ; null si le service était sans tarif. */
        public readonly ?int $priceCents,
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
