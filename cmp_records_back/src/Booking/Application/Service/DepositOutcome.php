<?php

namespace App\Booking\Application\Service;

/**
 * Sort de l'acompte lors de l'annulation d'une réservation.
 */
enum DepositOutcome: string
{
    /** Aucun acompte (service sans tarif, réservation antérieure au paiement en ligne) ou déjà réglé. */
    case NONE = 'none';
    /** Acompte encaissé, remboursé. */
    case REFUNDED = 'refunded';
    /** Acompte encaissé, conservé par le studio (annulation par le client à moins de 48 h). */
    case KEPT = 'kept';
    /** Acompte jamais payé : la session de paiement est fermée. */
    case VOIDED = 'voided';
}
