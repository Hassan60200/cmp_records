<?php

namespace App\Booking\Domain\Repository;

use App\Booking\Domain\Entity\Service;
use Symfony\Component\Uid\Uuid;

interface ServiceRepositoryInterface
{
    public function save(Service $service): void;

    /**
     * Suppression physique : réservée aux services auxquels aucune réservation n'est rattachée.
     */
    public function remove(Service $service): void;

    public function findById(Uuid $id): ?Service;

    public function findBySlug(string $slug): ?Service;

    /** Vrai si au moins une réservation (quel que soit son statut) est rattachée au service. */
    public function hasBookings(Uuid $serviceId): bool;

    /** Plus grand ordre d'affichage utilisé (0 s'il n'y a aucun service). */
    public function maxDisplayOrder(): int;
}
