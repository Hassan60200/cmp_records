<?php

namespace App\Booking\Application\Command\ExpireDepositPayment;

use Symfony\Component\Uid\Uuid;

/**
 * La session de paiement a expiré sans paiement (webhook checkout.session.expired, ou passage planifié de secours).
 */
final class ExpireDepositPaymentCommand
{
    public function __construct(
        public readonly ?Uuid $paymentId,
        public readonly ?string $checkoutSessionId,
        /** Heure courante du studio. */
        public readonly \DateTimeImmutable $now,
    ) {}
}
