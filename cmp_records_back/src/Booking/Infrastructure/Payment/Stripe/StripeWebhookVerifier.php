<?php

namespace App\Booking\Infrastructure\Payment\Stripe;

use Stripe\Exception\SignatureVerificationException;
use Stripe\WebhookSignature;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

/**
 * Vérifie la signature d'un webhook Stripe (en-tête Stripe-Signature "t=…,v1=…" : HMAC-SHA256 de "t.corps" avec
 * STRIPE_WEBHOOK_SECRET, horodatage à 5 min près contre le rejeu) puis extrait la session Checkout.
 * Vérification locale (aucun appel réseau) : les tests l'exercent réellement avec le secret factice de .env.test.
 */
final class StripeWebhookVerifier
{
    public function __construct(
        #[Autowire('%env(STRIPE_WEBHOOK_SECRET)%')]
        private readonly string $secret,
        /** Écart maximal entre l'horodatage signé et maintenant (protection contre le rejeu). */
        private readonly int $toleranceSeconds = 300,
    ) {}

    /**
     * @throws InvalidStripeWebhookException
     */
    public function verify(string $payload, ?string $signatureHeader): StripeWebhookEvent
    {
        if ('' === $this->secret || str_contains($this->secret, 'change_me')) {
            throw new InvalidStripeWebhookException('STRIPE_WEBHOOK_SECRET is not configured (set the real secret in .env.local).');
        }
        if (null === $signatureHeader || '' === $signatureHeader) {
            throw new InvalidStripeWebhookException('Missing Stripe-Signature header.');
        }

        try {
            WebhookSignature::verifyHeader($payload, $signatureHeader, $this->secret, $this->toleranceSeconds);
        } catch (SignatureVerificationException $e) {
            throw new InvalidStripeWebhookException('Invalid Stripe signature: '.$e->getMessage(), 0, $e);
        }

        $event = json_decode($payload, true);
        if (!\is_array($event) || !\is_string($event['id'] ?? null) || !\is_string($event['type'] ?? null)) {
            throw new InvalidStripeWebhookException('Unreadable Stripe event.');
        }

        $object = $event['data']['object'] ?? null;
        $isSession = \is_array($object) && 'checkout.session' === ($object['object'] ?? null);
        if (!$isSession) {
            return new StripeWebhookEvent($event['id'], $event['type'], null, null, null, null);
        }

        $intent = $object['payment_intent'] ?? null;
        if (\is_array($intent)) {
            $intent = $intent['id'] ?? null;
        }
        $reference = $object['metadata']['payment_id'] ?? $object['client_reference_id'] ?? null;

        return new StripeWebhookEvent(
            $event['id'],
            $event['type'],
            \is_string($object['id'] ?? null) ? $object['id'] : null,
            \is_string($object['payment_status'] ?? null) ? $object['payment_status'] : null,
            \is_string($intent) ? $intent : null,
            \is_string($reference) && Uuid::isValid($reference) ? Uuid::fromString($reference) : null,
        );
    }
}
