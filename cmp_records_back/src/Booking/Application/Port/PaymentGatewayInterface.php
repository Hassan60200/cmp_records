<?php

namespace App\Booking\Application\Port;

use App\Booking\Application\Exception\PaymentGatewayException;

/**
 * Prestataire de paiement en ligne (Stripe Checkout en production, faux adaptateur dans les tests).
 * Les montants sont en centimes TTC (EUR). Les appels doivent être idempotents vis-à-vis de $request->paymentId
 * (clé d'idempotence côté prestataire) : un appel rejoué ne crée ni deuxième session ni deuxième remboursement.
 */
interface PaymentGatewayInterface
{
    /**
     * Ouvre une session de paiement hébergée par le prestataire.
     *
     * @throws PaymentGatewayException prestataire indisponible, clé absente ou refus
     */
    public function createCheckoutSession(CheckoutSessionRequest $request): CheckoutSession;

    /**
     * Rembourse (totalement) un paiement encaissé. Renvoie l'identifiant du remboursement chez le prestataire.
     *
     * @throws PaymentGatewayException
     */
    public function refund(RefundRequest $request): string;

    /**
     * Ferme une session de paiement non payée (le client ne peut plus payer).
     * Renvoie false si la session a déjà été **payée** (le paiement va être confirmé par le webhook : ne pas
     * annuler la réservation) ; true si elle est expirée (par cet appel ou avant).
     *
     * @throws PaymentGatewayException
     */
    public function expireCheckoutSession(string $sessionId): bool;
}
