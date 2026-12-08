<?php

namespace App\Booking\Infrastructure\Payment\Stripe;

use Symfony\Component\Uid\Uuid;

/**
 * Événement Stripe vérifié, réduit à ce dont l'application a besoin (événements checkout.session.*).
 */
final class StripeWebhookEvent
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        /** Id de la session Checkout (data.object.id) ; null si l'objet n'est pas une session. */
        public readonly ?string $sessionId,
        /** "paid", "unpaid" ou "no_payment_required". */
        public readonly ?string $paymentStatus,
        public readonly ?string $paymentIntentId,
        /** Id du paiement de l'application (client_reference_id / metadata.payment_id). */
        public readonly ?Uuid $paymentId,
    ) {}
}
