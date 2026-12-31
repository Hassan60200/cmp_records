<?php

namespace App\Booking\Application\ReadModel\Planning;

use App\Booking\Domain\Enum\BookingOrigin;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\Money;

/**
 * Réservation telle qu'affichée dans le planning admin (lecture SQL, aucun agrégat). Porte la note interne :
 * à ne jamais réutiliser pour une sortie destinée au client.
 */
final class PlanningBookingView
{
    public function __construct(
        /** Numéro de réservation (exposé sous la clé "id"). */
        public readonly int $number,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        /** Durée en minutes (heures murales, end_at - start_at). */
        public readonly int $durationMinutes,
        public readonly BookingStatus $status,
        public readonly BookingOrigin $origin,
        public readonly string $serviceSlug,
        public readonly string $serviceName,
        public readonly string $serviceColor,
        /** Prix figé (centimes TTC) ; null si le service était sans tarif. */
        public readonly ?int $priceCents,
        public readonly ?PlanningDepositView $deposit,
        public readonly PlanningCustomerView $customer,
        public readonly ?string $internalNote,
        public readonly \DateTimeImmutable $createdAt,
    ) {}

    /**
     * Complète l'acompte d'une saisie du studio : à régler au studio, même calcul que sur le site (voir
     * PlanningDepositView). Sans effet pour une réservation du site ou annulée, ou si aucun acompte n'est dû.
     */
    public function withStudioDeposit(DepositPolicy $depositPolicy): self
    {
        if (null !== $this->deposit || !$this->origin->depositDueAtStudio() || BookingStatus::CANCELLED === $this->status) {
            return $this;
        }

        $amount = $depositPolicy->depositFor(null === $this->priceCents ? null : Money::fromCents($this->priceCents));
        if (null === $amount) {
            return $this;
        }

        return new self(
            $this->number, $this->startAt, $this->endAt, $this->durationMinutes, $this->status, $this->origin,
            $this->serviceSlug, $this->serviceName, $this->serviceColor, $this->priceCents,
            PlanningDepositView::dueAtStudio($amount->cents()),
            $this->customer, $this->internalNote, $this->createdAt,
        );
    }
}
