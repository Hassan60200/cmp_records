<?php

namespace App\Booking\Application\Command\ConfirmDepositPayment;

use Symfony\Component\Uid\Uuid;

/**
 * Le prestataire signale qu'une session de paiement a été payée (webhook checkout.session.completed).
 * Le paiement est retrouvé par son id (transmis au prestataire à la création de la session) ou, à défaut, par la session.
 */
final class ConfirmDepositPaymentCommand
{
    public function __construct(
        public readonly ?Uuid $paymentId,
        public readonly string $checkoutSessionId,
        /** Identifiant du paiement chez le prestataire (PaymentIntent), nécessaire aux remboursements. */
        public readonly ?string $providerPaymentId,
        /** Heure courante du studio. */
        public readonly \DateTimeImmutable $now,
    ) {}
}
