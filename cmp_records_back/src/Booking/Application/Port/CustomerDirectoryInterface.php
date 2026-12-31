<?php

namespace App\Booking\Application\Port;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Comptes clients vus du contexte Booking (saisie manuelle d'une réservation par le studio).
 */
interface CustomerDirectoryInterface
{
    /** Vrai si le compte existe et n'a pas été supprimé (anonymisé) par son titulaire. */
    public function isActiveCustomer(UserId $userId): bool;
}
