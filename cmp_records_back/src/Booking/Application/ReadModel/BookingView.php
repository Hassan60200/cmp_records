<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Enum\BookingStatus;
use Symfony\Component\Uid\Uuid;

/**
 * Réservation telle que lue par les requêtes (ni entité du domaine, ni entité Doctrine).
 */
final class BookingView
{
    public function __construct(
        public readonly Uuid $id,
        public readonly int $number,
        public readonly int $userId,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly string $totalTime,
        /** Slug du service ("recording"…). */
        public readonly string $serviceSlug,
        /** Nom actuel du service ("Enregistrement"…). */
        public readonly string $serviceName,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $updatedAt,
        public readonly BookingStatus $status,
        public readonly ?\DateTimeImmutable $cancelledAt,
        public readonly ?CustomerView $customer = null,
        /** Prix figé de la séance (centimes TTC) ; null si le service était sans tarif à la réservation. */
        public readonly ?int $priceCents = null,
        /** Prix horaire figé (centimes TTC) ; null si le service était sans tarif à la réservation. */
        public readonly ?int $hourlyPriceCents = null,
        /** Acompte en ligne ; null si aucun acompte n'a été demandé (service sans tarif, acompte sous le minimum, réservation antérieure). */
        public readonly ?BookingPaymentView $payment = null,
    ) {}
}
