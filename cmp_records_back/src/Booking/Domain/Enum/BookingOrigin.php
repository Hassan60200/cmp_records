<?php

namespace App\Booking\Domain\Enum;

/**
 * Origine d'une réservation (colonne `booking.origin`).
 *
 * - WEBSITE : réservée par le client sur le site (POST /api/bookings) ; un acompte est éventuellement payé en ligne
 *   (Stripe Checkout). Toutes les réservations antérieures à la saisie manuelle sont « website ».
 * - ADMIN : saisie par le studio (POST /admin/bookings, téléphone, comptoir…) : confirmée d'emblée, jamais de
 *   paiement en ligne ; l'acompte éventuel (même calcul que sur le site) est **à régler au studio**.
 */
enum BookingOrigin: string
{
    case WEBSITE = 'website';
    case ADMIN = 'admin';

    /** Vrai si l'acompte, quand il y en a un, se règle au studio et non en ligne. */
    public function depositDueAtStudio(): bool
    {
        return self::ADMIN === $this;
    }
}
