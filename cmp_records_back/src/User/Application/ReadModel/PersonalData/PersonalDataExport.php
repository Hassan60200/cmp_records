<?php

namespace App\User\Application\ReadModel\PersonalData;

/**
 * Données personnelles d'un client (droit d'accès et à la portabilité) : profil, réservations (toutes,
 * annulées comprises) et messages de contact envoyés avec l'adresse e-mail du compte.
 */
final class PersonalDataExport
{
    /**
     * @param list<ExportedBooking>        $bookings        par début de séance croissant
     * @param list<ExportedContactMessage> $contactMessages du plus ancien au plus récent
     */
    public function __construct(
        public readonly ExportedProfile $profile,
        public readonly array $bookings,
        public readonly array $contactMessages,
    ) {}
}
