<?php

namespace App\Booking\Application\Query\GetStudioAvailability;

final class GetStudioAvailabilityQuery
{
    /**
     * @param \DateTimeImmutable|null $from  premier jour, défaut : aujourd'hui
     * @param \DateTimeImmutable|null $to    dernier jour inclus, défaut : $from + 3 mois - 1 jour
     * @param \DateTimeImmutable      $today date du jour dans le fuseau du studio
     */
    public function __construct(
        public readonly ?\DateTimeImmutable $from,
        public readonly ?\DateTimeImmutable $to,
        public readonly \DateTimeImmutable $today,
    ) {}
}
