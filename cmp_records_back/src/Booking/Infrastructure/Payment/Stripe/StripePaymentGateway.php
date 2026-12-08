<?php

namespace App\Booking\Infrastructure\Payment\Stripe;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\CheckoutSession;
use App\Booking\Application\Port\CheckoutSessionClosure;
use App\Booking\Application\Port\CheckoutSessionRequest;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Application\Port\RefundRequest;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Adaptateur Stripe Checkout (stripe/stripe-php) du port PaymentGatewayInterface.
 *
 * - Session : mode "payment", carte uniquement (paiement immédiat : checkout.session.completed suffit), une ligne
 *   « Acompte … » au montant demandé, expiration = échéance du paiement (au moins 30 min, minimum de Stripe),
 *   client_reference_id et metadata.payment_id = id du paiement (retrouvé par le webhook), URL de retour vers
 *   le front (APP_FRONTEND_URL) : /booking/success?booking={numéro} (paiement validé, la page attend la
 *   confirmation par le webhook) et /booking/cancel?booking={numéro} (paiement abandonné).
 * - Clés d'idempotence : "checkout-{paymentId}" et "refund-{paymentId}" : un appel rejoué (retry, webhook livré
 *   deux fois) ne crée ni deuxième session ni deuxième remboursement.
 * - Clé secrète : STRIPE_SECRET_KEY (vraie valeur dans .env.local uniquement). Le client Stripe n'est créé qu'au
 *   premier appel : une clé absente ou factice n'empêche pas l'application de démarrer, elle fait échouer le
 *   paiement (PaymentGatewayException → 503).
 * Les erreurs Stripe sont converties en PaymentGatewayException (message technique journalisé, jamais renvoyé).
 */
final class StripePaymentGateway implements PaymentGatewayInterface
{
    /** Stripe refuse une expiration à moins de 30 min de la création de la session ; marge pour la latence. */
    private const MIN_SESSION_LIFETIME_SECONDS = 30 * 60 + 60;

    private ?StripeClient $client = null;

    public function __construct(
        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        private readonly string $secretKey,
        #[Autowire('%app.frontend_url%')]
        private readonly string $frontendUrl,
    ) {}

    public function createCheckoutSession(CheckoutSessionRequest $request): CheckoutSession
    {
        $frontendUrl = rtrim($this->frontendUrl, '/');
        $metadata = [
            'payment_id' => $request->paymentId->toRfc4122(),
            'booking_id' => $request->bookingId->toRfc4122(),
            'booking_number' => (string) $request->bookingNumber,
        ];

        try {
            $session = $this->client()->checkout->sessions->create([
                'mode' => 'payment',
                'allowed_payment_method_types' => ['card'],
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($request->currency),
                        'unit_amount' => $request->amountCents,
                        'product_data' => ['name' => $request->description],
                    ],
                ]],
                'client_reference_id' => $request->paymentId->toRfc4122(),
                'metadata' => $metadata,
                'payment_intent_data' => ['metadata' => $metadata, 'description' => $request->description],
                'expires_at' => max($request->expiresAt->getTimestamp(), time() + self::MIN_SESSION_LIFETIME_SECONDS),
                'success_url' => sprintf('%s/booking/success?booking=%d', $frontendUrl, $request->bookingNumber),
                'cancel_url' => sprintf('%s/booking/cancel?booking=%d', $frontendUrl, $request->bookingNumber),
                'locale' => 'fr',
            ], ['idempotency_key' => 'checkout-'.$request->paymentId->toRfc4122()]);
        } catch (ApiErrorException $e) {
            throw new PaymentGatewayException('Stripe: checkout session creation failed: '.$e->getMessage(), 0, $e);
        }

        if (null === $session->url) {
            throw new PaymentGatewayException('Stripe: checkout session without URL.');
        }

        return new CheckoutSession($session->id, $session->url);
    }

    public function refund(RefundRequest $request): string
    {
        try {
            $paymentIntent = $request->providerPaymentId;
            if (null === $paymentIntent && null !== $request->checkoutSessionId) {
                $paymentIntent = $this->paymentIntentOf($this->client()->checkout->sessions->retrieve($request->checkoutSessionId));
            }
            if (null === $paymentIntent) {
                throw new PaymentGatewayException(sprintf('Stripe: no payment intent to refund for payment %s.', $request->paymentId));
            }

            $refund = $this->client()->refunds->create([
                'payment_intent' => $paymentIntent,
                'amount' => $request->amountCents,
                'metadata' => [
                    'payment_id' => $request->paymentId->toRfc4122(),
                    'booking_id' => $request->bookingId->toRfc4122(),
                ],
            ], ['idempotency_key' => 'refund-'.$request->paymentId->toRfc4122()]);
        } catch (ApiErrorException $e) {
            throw new PaymentGatewayException('Stripe: refund failed: '.$e->getMessage(), 0, $e);
        }

        return $refund->id;
    }

    public function expireCheckoutSession(string $sessionId): CheckoutSessionClosure
    {
        try {
            $session = $this->client()->checkout->sessions->retrieve($sessionId);
            if (Session::STATUS_COMPLETE === $session->status) {
                return Session::PAYMENT_STATUS_UNPAID === $session->payment_status
                    ? CheckoutSessionClosure::processing()
                    : CheckoutSessionClosure::paid($this->paymentIntentOf($session));
            }
            if (Session::STATUS_OPEN === $session->status) {
                $this->client()->checkout->sessions->expire($sessionId);
            }
        } catch (ApiErrorException $e) {
            throw new PaymentGatewayException('Stripe: checkout session expiration failed: '.$e->getMessage(), 0, $e);
        }

        return CheckoutSessionClosure::expired();
    }

    private function paymentIntentOf(Session $session): ?string
    {
        $intent = $session->payment_intent;

        return \is_string($intent) ? $intent : $intent?->id;
    }

    private function client(): StripeClient
    {
        if (null !== $this->client) {
            return $this->client;
        }
        // Valeur factice de .env ("..._change_me_in_env_local") ou vide : pas d'appel à Stripe
        if ('' === $this->secretKey || str_contains($this->secretKey, 'change_me')) {
            throw new PaymentGatewayException('STRIPE_SECRET_KEY is not configured (set the real key in .env.local).');
        }

        return $this->client = new StripeClient($this->secretKey);
    }
}
