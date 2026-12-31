<?php

namespace App\Booking\Application\ReadModel\Planning;

use App\Booking\Application\ReadModel\StudioClosureView;

/**
 * Lecture du planning admin (SQL direct, aucun agrégat, nombre de requêtes constant). L'acompte des vues renvoyées
 * ne porte que le paiement en ligne (Stripe) ; celui des saisies du studio est complété par le cas d'usage.
 */
interface PlanningReadModelInterface
{
    /**
     * Réservations (tous statuts) qui chevauchent [from, to[ (start < to ET end > from), triées par début puis numéro,
     * avec service, client, paiement et note interne. Heures murales du studio.
     *
     * @return list<PlanningBookingView>
     */
    public function findBookings(\DateTimeImmutable $from, \DateTimeImmutable $to): array;

    public function findBooking(int $number): ?PlanningBookingView;

    /**
     * Fermetures qui chevauchent [from, to[, triées par début.
     *
     * @return list<StudioClosureView>
     */
    public function findClosures(\DateTimeImmutable $from, \DateTimeImmutable $to): array;
}
