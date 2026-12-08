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
     * Ferme une session de paiement non payée (le client ne peut plus payer) et renvoie son état :
     * expirée (par cet appel ou avant), **payée** (avec l'identifiant du paiement : ne pas annuler la réservation,
     * l'acompte est encaissé même si le webhook n'est jamais arrivé) ou en cours de traitement.
     *
     * @throws PaymentGatewayException
     */
    public function expireCheckoutSession(string $sessionId): CheckoutSessionClosure;
}
