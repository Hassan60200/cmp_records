<?php

namespace App\Reporting\Application\ReadModel;

/**
 * Prochaine réservation confirmée. Donnée personnelle limitée au nom du client (ni e-mail ni téléphone).
 */
final class UpcomingBooking
{
    public function __construct(
        /** Numéro de réservation (exposé sous la clé "id", comme les autres routes). */
        public readonly int $number,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        /** Slug du service. */
        public readonly string $service,
        /** Nom actuel du service. */
        public readonly string $serviceName,
        public readonly string $customerFirstName,
        public readonly string $customerLastName,
    ) {}
}
