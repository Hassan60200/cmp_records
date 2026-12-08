<?php

namespace App\Booking\Application\Port;

/**
 * Résultat de PaymentGatewayInterface::expireCheckoutSession : ce que le prestataire sait de la session.
 */
final class CheckoutSessionClosure
{
    private function __construct(
        public readonly CheckoutSessionState $state,
        /** Identifiant du paiement chez le prestataire (PaymentIntent) quand la session est payée, pour les remboursements. */
        public readonly ?string $providerPaymentId = null,
    ) {}

    /** Session fermée (par cet appel ou avant) : le client ne peut plus payer. */
    public static function expired(): self
    {
        return new self(CheckoutSessionState::EXPIRED);
    }

    /** Session payée : l'acompte est encaissé, même si le webhook n'est jamais arrivé. */
    public static function paid(?string $providerPaymentId): self
    {
        return new self(CheckoutSessionState::PAID, $providerPaymentId);
    }

    /** Session terminée mais paiement pas encore réglé (moyen de paiement différé) : ni payée ni annulable. */
    public static function processing(): self
    {
        return new self(CheckoutSessionState::PROCESSING);
    }

    public function isExpired(): bool
    {
        return CheckoutSessionState::EXPIRED === $this->state;
    }

    public function isPaid(): bool
    {
        return CheckoutSessionState::PAID === $this->state;
    }
}
