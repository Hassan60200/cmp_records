<?php

namespace App\Booking\Application\ReadModel\Planning;

use App\Booking\Domain\Enum\PaymentStatus;

/**
 * Acompte d'une réservation dans le planning admin.
 *
 * - Réservation du site avec paiement Stripe : status = statut du paiement (pending, paid, refunded, expired),
 *   amountCents = montant de l'acompte demandé.
 * - Saisie par le studio (origine admin), non annulée, dont le prix figé appelle un acompte selon la même règle que
 *   le site (DepositPolicy : prix connu et acompte ≥ 0,50 €) : status = "due_at_studio" (à régler au studio),
 *   amountCents = acompte calculé avec le pourcentage actuel (BOOKING_DEPOSIT_PERCENT).
 * Aucun des deux cas : pas de vue (null).
 */
final class PlanningDepositView
{
    public const DUE_AT_STUDIO = 'due_at_studio';

    public function __construct(
        public readonly string $status,
        public readonly int $amountCents,
    ) {}

    public static function ofPayment(PaymentStatus $status, int $amountCents): self
    {
        return new self($status->value, $amountCents);
    }

    public static function dueAtStudio(int $amountCents): self
    {
        return new self(self::DUE_AT_STUDIO, $amountCents);
    }

    public function is(PaymentStatus|string $status): bool
    {
        return $this->status === ($status instanceof PaymentStatus ? $status->value : $status);
    }
}
