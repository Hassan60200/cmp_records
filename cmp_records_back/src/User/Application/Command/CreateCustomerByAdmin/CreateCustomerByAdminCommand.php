<?php

namespace App\User\Application\Command\CreateCustomerByAdmin;

/**
 * Création d'un compte client par le studio. Aucun rôle ni mot de passe : le compte est toujours ROLE_CUSTOMER,
 * le client définit son mot de passe avec le lien d'invitation.
 */
final class CreateCustomerByAdminCommand
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $cellPhone,
    ) {}
}
