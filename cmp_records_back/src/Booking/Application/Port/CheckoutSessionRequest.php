<?php

namespace App\Booking\Application\Port;

use Symfony\Component\Uid\Uuid;

/**
 * Demande d'ouverture d'une session de paiement d'acompte.
 */
final class CheckoutSessionRequest
{
    public function __construct(
        public readonly Uuid $paymentId,
        public readonly Uuid $bookingId,
        /** Numéro de réservation (affiché au client, sert aussi aux URL de retour vers le front). */
        public readonly int $bookingNumber,
        public readonly int $amountCents,
        public readonly string $currency,
        /** Libellé de la ligne payée ("Acompte 30 % - Enregistrement - réservation #42"). */
        public readonly string $description,
        public readonly \DateTimeImmutable $expiresAt,
    ) {}
}
