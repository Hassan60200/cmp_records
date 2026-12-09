<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\ValueObject\TimeSlot;

/**
 * Créneau occupé du calendrier public (GET /api/booking/slots) : horaire, service réservé (slug et couleur) et
 * "mine" (la réservation appartient-elle au visiteur ?). Aucune donnée client : ni id de réservation, ni id ou nom
 * d'utilisateur ; "mine" est calculé en SQL par comparaison avec l'utilisateur du JWT, l'id du propriétaire ne
 * quitte pas la base.
 */
final class BusySlotView
{
    public function __construct(
        public readonly TimeSlot $slot,
        public readonly string $serviceSlug,
        /** "#RRGGBB" (majuscules). */
        public readonly string $serviceColor,
        /** true seulement si la réservation est celle du visiteur connecté ; false pour un visiteur anonyme. */
        public readonly bool $mine,
    ) {}
}
