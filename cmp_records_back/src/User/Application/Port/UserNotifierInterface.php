<?php

namespace App\User\Application\Port;

use App\User\Domain\Entity\User;

interface UserNotifierInterface
{
    /**
     * Envoie le lien de réinitialisation du mot de passe.
     */
    public function passwordResetRequested(User $user, string $resetToken): void;

    /**
     * Confirme que le mot de passe a été changé.
     */
    public function passwordWasReset(User $user): void;
}
