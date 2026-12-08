<?php

namespace App\Booking\Domain\Enum;

/**
 * Cycle de vie du paiement d'un acompte (Payment).
 *
 * - PENDING : session de paiement ouverte, en attente du client (la réservation est PENDING) ;
 * - PAID : acompte encaissé (la réservation est confirmée, ou annulée avec acompte conservé) ;
 * - REFUNDED : acompte remboursé (état final) ;
 * - EXPIRED : jamais payé (session expirée, abandonnée ou annulée avec la réservation) ; un paiement tardif
 *   (encaissé après l'expiration) repasse à PAID puis est remboursé.
 */
enum PaymentStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case REFUNDED = 'refunded';
    case EXPIRED = 'expired';
}
