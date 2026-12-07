<?php

namespace App\User\Application\Port;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Réservations du client vues depuis le contexte User (implémenté par l'Infrastructure, qui délègue au
 * contexte Booking) : le contexte User ne dépend ni du domaine ni de l'application Booking.
 */
interface CustomerBookingsInterface
{
    /**
     * Annule toutes les réservations à venir (séance pas encore commencée, heure du studio) du client dont le
     * compte est supprimé, et lui confirme chaque annulation par e-mail : à appeler **avant** d'effacer
     * son adresse.
     *
     * @return int nombre de réservations annulées
     */
    public function cancelUpcomingBookingsOfDeletedAccount(UserId $customerId): int;
}
