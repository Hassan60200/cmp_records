<?php

namespace App\User\Application\ReadModel\PersonalData;

/**
 * Profil exporté (ni empreinte du mot de passe, ni jeton de réinitialisation).
 */
final class ExportedProfile
{
    /**
     * @param list<string> $roles rôles enregistrés
     */
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $cellPhone,
        public readonly array $roles,
        /** Null pour les comptes créés avant l'enregistrement de la date d'inscription. */
        public readonly ?\DateTimeImmutable $createdAt,
    ) {}
}
