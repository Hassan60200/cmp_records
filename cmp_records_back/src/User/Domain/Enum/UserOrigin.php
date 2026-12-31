<?php

namespace App\User\Domain\Enum;

/**
 * Origine d'un compte (colonne `users.origin`).
 *
 * - WEBSITE : inscription par le client sur le site (POST /api/registration). Tous les comptes antérieurs à la
 *   création par l'administration sont « website ».
 * - ADMIN : compte client créé par le studio (POST /admin/users), sans mot de passe : le client le définit avec le
 *   lien d'invitation reçu par e-mail. La date de création est `users.created_at`, comme pour une inscription.
 */
enum UserOrigin: string
{
    case WEBSITE = 'website';
    case ADMIN = 'admin';
}
