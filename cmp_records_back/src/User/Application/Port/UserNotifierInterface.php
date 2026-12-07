<?php

namespace App\User\Application\Port;

use App\User\Domain\Entity\User;

interface UserNotifierInterface
{
    /**
     * Souhaite la bienvenue après l'inscription. Ne lève pas d'exception :
     * un e-mail qui ne part pas ne doit pas faire échouer l'inscription.
     */
    public function userRegistered(User $user): void;

    /**
     * Envoie le lien de réinitialisation du mot de passe.
     */
    public function passwordResetRequested(User $user, string $resetToken): void;

    /**
     * Confirme que le mot de passe a été changé.
     */
    public function passwordWasReset(User $user): void;

    /**
     * Confirme au client le changement de mot de passe fait depuis son espace.
     * Ne lève pas d'exception : le mot de passe est déjà changé.
     */
    public function passwordChanged(User $user): void;
}
