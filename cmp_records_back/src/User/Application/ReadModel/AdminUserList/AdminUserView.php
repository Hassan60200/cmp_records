<?php

namespace App\User\Application\ReadModel\AdminUserList;

/**
 * Utilisateur tel que listé dans l'administration (sans mot de passe ni jeton de réinitialisation).
 */
final class AdminUserView
{
    /**
     * @param list<string>            $roles
     * @param \DateTimeImmutable|null $createdAt date d'inscription (`users.created_at`, fuseau PHP par défaut) ;
     *                                           null pour les comptes antérieurs à son enregistrement (date inconnue)
     * @param int                     $bookingsCount          réservations non annulées (confirmées + en attente d'acompte)
     * @param int                     $cancelledBookingsCount réservations annulées
     */
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $cellPhone,
        public readonly array $roles,
        public readonly ?\DateTimeImmutable $createdAt,
        public readonly int $bookingsCount,
        public readonly int $cancelledBookingsCount,
    ) {}
}
