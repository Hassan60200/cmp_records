<?php

namespace App\Booking\Domain\Repository;

use App\Booking\Domain\Entity\StudioClosure;
use Symfony\Component\Uid\Uuid;

/**
 * Une fermeture supprimée disparaît (pas d'historique) : les créneaux concernés redeviennent réservables.
 */
interface StudioClosureRepositoryInterface
{
    public function save(StudioClosure $closure): void;

    public function remove(StudioClosure $closure): void;

    public function findById(Uuid $id): ?StudioClosure;

    /**
     * Fermetures qui chevauchent [start, end[ (closure.start < end ET start < closure.end), triées par début.
     *
     * @return list<StudioClosure>
     */
    public function findOverlapping(\DateTimeImmutable $start, \DateTimeImmutable $end): array;

    /**
     * @return list<StudioClosure> triées par début
     */
    public function findAll(): array;
}
