<?php

namespace App\Booking\Application\Query\ListBusySlots;

use App\Booking\Application\ReadModel\BookingReadModelInterface;
use App\Booking\Application\ReadModel\BusySlotView;

/**
 * Créneaux déjà pris, sans aucune donnée client (calendrier public) : horaire, service (slug, couleur) et "mine".
 */
final class ListBusySlotsHandler
{
    public function __construct(
        private readonly BookingReadModelInterface $readModel,
    ) {}

    /**
     * @return list<BusySlotView>
     */
    public function __invoke(ListBusySlotsQuery $query): array
    {
        return $this->readModel->findBusySlots($query->from, $query->to, $query->viewer);
    }
}
