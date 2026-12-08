<?php

namespace App\Booking\Application\Command\ConfirmDepositPayment;

/**
 * Résultat du traitement d'un événement de paiement (webhook ou passage planifié). Tous ces cas répondent 200
 * au prestataire : un événement rejoué ou inconnu ne doit pas être renvoyé indéfiniment.
 */
enum PaymentEventOutcome: string
{
    /** Acompte payé, réservation confirmée. */
    case CONFIRMED = 'confirmed';
    /** Paiement arrivé alors que la réservation était déjà annulée : remboursé aussitôt. */
    case LATE_PAYMENT_REFUNDED = 'late_payment_refunded';
    /** Délai dépassé : réservation annulée, créneau libéré. */
    case EXPIRED = 'expired';
    /** Événement déjà traité (livraison en double) : aucun effet. */
    case ALREADY_PROCESSED = 'already_processed';
    /** Aucun paiement ne correspond (autre application sur le même compte, données de test) : ignoré. */
    case UNKNOWN_PAYMENT = 'unknown_payment';
}
