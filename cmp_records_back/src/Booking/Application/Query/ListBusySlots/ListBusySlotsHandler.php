<?php

namespace App\Booking\Application\Query\ListBusySlots;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Domain\ValueObject\TimeSlot;

/**
 * Créneaux déjà pris, sans aucune donnée client (calendrier public).
 */
final class ListBusySlotsHandler
{
    public function __construct(
        private readonly BookingReadModelInterface $readModel,
    ) {}

    /**
     * @return list<TimeSlot>
     */
    public function __invoke(ListBusySlotsQuery $query): array
    {
        return $this->readModel->findBusySlots($query->from, $query->to);
    }
}
