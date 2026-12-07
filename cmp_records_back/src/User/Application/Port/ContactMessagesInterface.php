<?php

namespace App\User\Application\Port;

/**
 * Messages du formulaire de contact vus depuis le contexte User (implémenté par l'Infrastructure, qui délègue
 * au contexte Contact). Ils ne sont liés au compte que par l'adresse e-mail (pas de clé étrangère).
 */
interface ContactMessagesInterface
{
    /**
     * Efface les messages envoyés depuis cette adresse (casse ignorée).
     *
     * @return int nombre de messages effacés
     */
    public function eraseMessagesSentFrom(string $email): int;
}
