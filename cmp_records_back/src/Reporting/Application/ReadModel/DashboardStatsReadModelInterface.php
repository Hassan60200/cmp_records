<?php

namespace App\Reporting\Application\ReadModel;

use App\Reporting\Domain\ValueObject\StatsPeriod;

/**
 * Lectures agrégées pour le tableau de bord admin (SQL direct, aucun agrégat chargé).
 *
 * Rattachement des réservations : par l'heure de début de la séance (heure locale du studio), quel que soit
 * leur statut ; une réservation annulée est donc comptée dans le mois de sa séance, pas de son annulation.
 */
interface DashboardStatsReadModelInterface
{
    /**
     * Réservations par statut, par mois de séance. Seuls les mois qui ont des réservations sont renvoyés.
     *
     * @return list<MonthlyBookingFigures>
     */
    public function bookingFiguresByMonth(StatsPeriod $period): array;

    /**
     * Comptes non admin créés dans chaque mois de la période (mois sans inscription : absents ou 0).
     *
     * @return array<string, int> mois "YYYY-MM" => nombre
     */
    public function newCustomersByMonth(StatsPeriod $period): array;

    /**
     * Réservations confirmées par service : tous les services **actifs** (à 0 s'ils n'ont aucune réservation
     * confirmée sur la période) et les services **inactifs** qui en ont, dans l'ordre d'affichage du catalogue.
     *
     * @return list<ServiceFigures>
     */
    public function confirmedByService(StatsPeriod $period): array;

    /**
     * Créneaux des réservations confirmées les plus fréquents (plus demandé d'abord ; à égalité : lundi d'abord,
     * puis heure croissante).
     *
     * @return list<PopularSlot>
     */
    public function popularSlots(StatsPeriod $period, int $limit): array;

    /**
     * Réservations confirmées dont la séance commence strictement après $now (heure du studio), la plus proche d'abord.
     *
     * @return list<UpcomingBooking>
     */
    public function upcomingConfirmed(\DateTimeImmutable $now, int $limit): array;

    /** Messages de contact non lus à cet instant (tous, indépendamment de la période). */
    public function unreadContactMessages(): int;
}
