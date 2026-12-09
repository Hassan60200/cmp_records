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

    /**
     * Envoie l'invitation à définir son mot de passe (compte créé par le studio) : lien avec le jeton en clair,
     * valable jusqu'à $expiresAt. Ne lève pas d'exception : renvoie false si l'envoi a échoué (échec journalisé),
     * le cas d'usage décide de la suite (compte créé quand même, ou 503 pour un renvoi).
     */
    public function customerInvited(User $user, string $invitationToken, \DateTimeImmutable $expiresAt): bool;
}
