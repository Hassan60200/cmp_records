<?php

namespace App\User\Application\ReadModel\PersonalData;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Lecture des données d'un client dans les tables des contextes User, Booking et Contact (comme le contexte
 * Reporting : requêtes directes, aucun agrégat chargé).
 */
interface PersonalDataReadModelInterface
{
    /**
     * Null si le compte n'existe pas ou a été supprimé.
     */
    public function export(UserId $userId): ?PersonalDataExport;
}
