<?php

namespace App\Booking\Domain\Repository;

use App\Booking\Domain\ValueObject\WeeklyOpeningHours;

interface OpeningHoursRepositoryInterface
{
    /**
     * Semaine type du studio. Un jour absent du stockage prend les horaires par défaut (09:00-22:00, ouvert).
     */
    public function get(): WeeklyOpeningHours;

    public function save(WeeklyOpeningHours $openingHours): void;
}
