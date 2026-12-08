<?php

namespace App\Booking\Domain\Enum;

/**
 * Cycle de vie d'une réservation.
 *
 * - PENDING : créneau retenu en attente de l'acompte (service avec prix, paiement en ligne) ; devient CONFIRMED
 *   au paiement ou CANCELLED à l'expiration du délai de paiement ;
 * - CONFIRMED : réservation ferme (service sans prix dès la création, sinon après paiement de l'acompte) ;
 * - CANCELLED : annulée par le client ou par le studio, ou délai de paiement expiré ; état final, le créneau
 *   redevient libre.
 *
 * Une réservation annulée n'est jamais supprimée : elle reste dans l'historique.
 */
enum BookingStatus: string
{
    case PENDING = 'pending';
    case CONFIRMED = 'confirmed';
    case CANCELLED = 'cancelled';

    /** Une réservation non annulée occupe son créneau (une réservation en attente d'acompte le bloque aussi). */
    public function holdsSlot(): bool
    {
        return self::CANCELLED !== $this;
    }
}
