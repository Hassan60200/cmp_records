<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Booking\Domain\Enum\BookingStatus;
use Symfony\Component\Uid\Uuid;

/**
 * Résultat de CreateBooking : l'identité de la réservation et son numéro attribué à l'enregistrement, son statut
 * et, si un acompte est demandé (statut PENDING), le paiement à effectuer.
 */
final class BookingCreated
{
    public function __construct(
        public readonly Uuid $id,
        public readonly int $number,
        /** Prix figé de la séance en centimes TTC ; null si le service est sans tarif. */
        public readonly ?int $priceCents = null,
        public readonly BookingStatus $status = BookingStatus::CONFIRMED,
        /** Acompte à payer (centimes TTC) ; null si aucun acompte n'est demandé. */
        public readonly ?int $depositCents = null,
        /** URL de la page de paiement du prestataire ; null si aucun acompte n'est demandé. */
        public readonly ?string $paymentUrl = null,
        /** Échéance du paiement ; passé ce délai la réservation est annulée. */
        public readonly ?\DateTimeImmutable $paymentExpiresAt = null,
    ) {}
}
