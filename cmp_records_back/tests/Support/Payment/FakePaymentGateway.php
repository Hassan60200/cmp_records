<?php

namespace App\Tests\Support\Payment;

use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\CheckoutSession;
use App\Booking\Application\Port\CheckoutSessionClosure;
use App\Booking\Application\Port\CheckoutSessionRequest;
use App\Booking\Application\Port\PaymentGatewayInterface;
use App\Booking\Application\Port\RefundRequest;

/**
 * Faux prestataire de paiement des tests (branché à la place de Stripe par config/services.yaml, when@test) :
 * aucune requête réseau, aucune clé. Il enregistre les appels et peut simuler des pannes ou des sessions payées.
 *
 * État **statique** : le client de test redémarre le noyau (et donc le conteneur) avant chaque requête, un état
 * d'instance serait perdu entre la préparation du test et la requête. Appeler reset() dans setUp().
 */
final class FakePaymentGateway implements PaymentGatewayInterface
{
    /** @var array<string, CheckoutSessionRequest> sessions créées, par id */
    private static array $sessions = [];
    /** @var list<RefundRequest> */
    private static array $refunds = [];
    /** @var list<string> sessions fermées par expireCheckoutSession */
    private static array $expiredSessions = [];
    /** @var array<string, string> sessions déjà payées (expireCheckoutSession les renvoie payées), avec leur PaymentIntent */
    private static array $completedSessions = [];
    private static bool $failing = false;

    public static function reset(): void
    {
        self::$sessions = [];
        self::$refunds = [];
        self::$expiredSessions = [];
        self::$completedSessions = [];
        self::$failing = false;
    }

    /** Toutes les opérations suivantes échouent (prestataire indisponible). */
    public static function failFromNowOn(bool $failing = true): void
    {
        self::$failing = $failing;
    }

    /** La session a été payée chez le prestataire (même si aucun webhook n'est arrivé). */
    public static function markSessionCompleted(string $sessionId, string $providerPaymentId = 'pi_fake_paid'): void
    {
        self::$completedSessions[$sessionId] = $providerPaymentId;
    }

    /** @return array<string, CheckoutSessionRequest> */
    public static function sessions(): array
    {
        return self::$sessions;
    }

    /** URL de paiement renvoyée pour la session $sessionId. */
    public static function checkoutUrlOf(string $sessionId): string
    {
        return 'https://checkout.stripe.com/c/pay/cs_test_fake_'.substr($sessionId, \strlen('cs_fake_'));
    }

    public static function lastSessionId(): string
    {
        $ids = array_keys(self::$sessions);

        return $ids[\count($ids) - 1] ?? throw new \LogicException('Aucune session créée.');
    }

    /** @return list<RefundRequest> */
    public static function refunds(): array
    {
        return self::$refunds;
    }

    /** @return list<string> */
    public static function expiredSessions(): array
    {
        return self::$expiredSessions;
    }

    public function createCheckoutSession(CheckoutSessionRequest $request): CheckoutSession
    {
        $this->failIfRequested();

        // Idempotent comme Stripe : même paiement → même session
        $id = 'cs_fake_'.$request->paymentId->toBase58();
        self::$sessions[$id] = $request;

        // URL au format de Stripe Checkout, manifestement factice (jamais ouverte par les tests)
        return new CheckoutSession($id, self::checkoutUrlOf($id));
    }

    public function refund(RefundRequest $request): string
    {
        $this->failIfRequested();

        $id = 're_fake_'.$request->paymentId->toBase58();
        foreach (self::$refunds as $refund) {
            if ($refund->paymentId->equals($request->paymentId)) {
                // Clé d'idempotence : pas de second remboursement
                return $id;
            }
        }
        self::$refunds[] = $request;

        return $id;
    }

    public function expireCheckoutSession(string $sessionId): CheckoutSessionClosure
    {
        $this->failIfRequested();

        if (isset(self::$completedSessions[$sessionId])) {
            return CheckoutSessionClosure::paid(self::$completedSessions[$sessionId]);
        }
        self::$expiredSessions[] = $sessionId;

        return CheckoutSessionClosure::expired();
    }

    private function failIfRequested(): void
    {
        if (self::$failing) {
            throw new PaymentGatewayException('Fake gateway: unavailable.');
        }
    }
}
