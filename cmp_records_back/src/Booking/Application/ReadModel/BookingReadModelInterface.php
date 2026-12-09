<?php

namespace App\Booking\Application\ReadModel;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Côté lecture du contexte Booking : requêtes d'affichage, sans charger l'agrégat.
 */
interface BookingReadModelInterface
{
    public function findByNumber(int $number): ?BookingView;

    /**
     * Réservations du client, annulées comprises (chaque vue porte son statut).
     *
     * @return list<BookingView>
     */
    public function findByCustomer(UserId $userId): array;

    /**
     * Toutes les réservations, annulées comprises, avec le client renseigné (vue admin).
     *
     * @return list<BookingView>
     */
    public function findAllWithCustomer(): array;

    /**
     * Créneaux occupés (réservations non annulées) qui chevauchent [from, to[, triés par début, avec le slug et la
     * couleur du service ; "mine" = réservation de $viewer (toujours false si $viewer est null : visiteur anonyme).
     *
     * @return list<BusySlotView>
     */
    public function findBusySlots(\DateTimeImmutable $from, \DateTimeImmutable $to, ?UserId $viewer = null): array;

    /**
     * Réservations confirmées qui chevauchent [from, to[ (start < to ET end > from), avec le client renseigné,
     * triées par début (réservations touchées par une fermeture du studio).
     *
     * @return list<BookingView>
     */
    public function findConfirmedOverlapping(\DateTimeImmutable $from, \DateTimeImmutable $to): array;

    public function customerExists(UserId $userId): bool;
}
