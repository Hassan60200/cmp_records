<?php

namespace App\Booking\Application\Query\ListServices;

use App\Booking\Application\ReadModel\ServiceReadModelInterface;
use App\Booking\Application\ReadModel\ServiceView;

/**
 * Administration : tous les services (actifs ou non) avec leur nombre de réservations.
 */
final class ListServicesHandler
{
    public function __construct(
        private readonly ServiceReadModelInterface $services,
    ) {}

    /**
     * @return list<ServiceView>
     */
    public function __invoke(ListServicesQuery $query): array
    {
        return $this->services->findAll();
    }
}
