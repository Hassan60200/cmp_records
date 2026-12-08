<?php

namespace App\Booking\Application\Port;

use Symfony\Component\Uid\Uuid;

/**
 * Remboursement d'un acompte encaissé.
 */
final class RefundRequest
{
    public function __construct(
        public readonly Uuid $paymentId,
        public readonly Uuid $bookingId,
        /** Identifiant du paiement chez le prestataire (PaymentIntent Stripe) ; null si inconnu. */
        public readonly ?string $providerPaymentId,
        /** Session de paiement d'origine (permet de retrouver le paiement si son identifiant manque). */
        public readonly ?string $checkoutSessionId,
        public readonly int $amountCents,
    ) {}
}
