<?php

namespace App\Booking\Domain\Enum;

/**
 * Auteur d'une annulation, qui décide du sort de l'acompte (DepositRefundPolicy).
 */
enum CancelledBy: string
{
    /** Le client (annulation depuis son espace ou suppression de son compte). */
    case CUSTOMER = 'customer';
    /** Le studio (admin). */
    case STUDIO = 'studio';
}
