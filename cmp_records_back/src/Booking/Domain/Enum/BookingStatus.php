<?php

namespace App\Booking\Domain\Enum;

/**
 * Cycle de vie d'une réservation.
 *
 * - PENDING : créneau retenu en attente de l'acompte (paiement Stripe, pas encore branché) ;
 * - CONFIRMED : réservation ferme (aujourd'hui, toute création donne CONFIRMED) ;
 * - CANCELLED : annulée par le client ou par le studio ; état final, le créneau redevient libre.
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
