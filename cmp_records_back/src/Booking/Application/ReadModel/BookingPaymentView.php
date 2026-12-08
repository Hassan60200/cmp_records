<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Enum\PaymentStatus;

/**
 * Acompte d'une réservation tel que lu pour l'affichage (null dans BookingView si aucun acompte n'a été demandé).
 * Dates en heure murale du studio (Europe/Paris), comme les dates de la réservation.
 */
final class BookingPaymentView
{
    public function __construct(
        public readonly PaymentStatus $status,
        /** Montant de l'acompte, centimes TTC. */
        public readonly int $amountCents,
        /** Échéance du paiement (passée, la réservation est annulée et le créneau libéré). */
        public readonly \DateTimeImmutable $expiresAt,
        public readonly ?\DateTimeImmutable $paidAt,
        public readonly ?\DateTimeImmutable $refundedAt,
        /** URL de la page de paiement du prestataire ; ne pas l'exposer telle quelle : voir paymentUrlAt(). */
        private readonly ?string $checkoutUrl,
    ) {}

    /**
     * URL où le client peut (encore) payer : seulement si le paiement est en attente et que l'échéance n'est pas
     * atteinte à l'instant $now (heure du studio) ; null sinon (payé, remboursé, expiré, ou délai dépassé avant
     * le passage du webhook / du filet de sécurité). Même règle que Payment::isPayableAt.
     */
    public function paymentUrlAt(\DateTimeImmutable $now): ?string
    {
        return Payment::payable($this->status, $this->checkoutUrl, $this->expiresAt, $now) ? $this->checkoutUrl : null;
    }
}
