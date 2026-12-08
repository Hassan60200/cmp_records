<?php

namespace App\Booking\Infrastructure\ApiPlatform\Resource;

use App\Booking\Application\ReadModel\BookingPaymentView;

/**
 * Acompte d'une réservation dans BookingResource (clé "payment", null sans acompte). Dates sérialisées comme
 * les autres dates de la ressource (heure murale de Paris).
 */
final class BookingPaymentOutput
{
    public function __construct(
        /** pending | paid | refunded | expired */
        public string $status,
        public int $amountCents,
        public \DateTimeImmutable $expiresAt,
        public ?\DateTimeImmutable $paidAt,
        public ?\DateTimeImmutable $refundedAt,
        /** Page de paiement : seulement tant que le paiement est en attente et non échu, sinon null. */
        public ?string $paymentUrl,
    ) {}

    public static function fromView(BookingPaymentView $view, \DateTimeImmutable $now): self
    {
        return new self(
            status: $view->status->value,
            amountCents: $view->amountCents,
            expiresAt: $view->expiresAt,
            paidAt: $view->paidAt,
            refundedAt: $view->refundedAt,
            paymentUrl: $view->paymentUrlAt($now),
        );
    }
}
