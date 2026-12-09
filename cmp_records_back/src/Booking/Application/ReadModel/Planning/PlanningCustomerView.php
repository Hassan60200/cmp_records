<?php

namespace App\Booking\Application\ReadModel\Planning;

/**
 * Client d'une réservation dans le planning admin. Compte supprimé : données anonymisées (« Compte supprimé »).
 */
final class PlanningCustomerView
{
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $phone,
        public readonly bool $deleted,
    ) {}
}
