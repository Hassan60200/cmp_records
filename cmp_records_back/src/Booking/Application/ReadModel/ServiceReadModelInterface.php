<?php

namespace App\Booking\Application\ReadModel;

use Symfony\Component\Uid\Uuid;

/**
 * Lectures des services (SQL direct, sans hydrater l'agrégat). Tri : ordre d'affichage puis nom.
 */
interface ServiceReadModelInterface
{
    /**
     * Services actifs (catalogue public).
     *
     * @return list<ServiceView>
     */
    public function findActive(): array;

    /**
     * Tous les services, actifs ou non, avec leur nombre de réservations (administration).
     *
     * @return list<ServiceView>
     */
    public function findAll(): array;

    public function findById(Uuid $id): ?ServiceView;
}
