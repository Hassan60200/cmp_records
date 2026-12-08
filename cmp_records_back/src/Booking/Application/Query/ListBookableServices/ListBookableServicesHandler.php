<?php

namespace App\Booking\Application\Query\ListBookableServices;

use App\Booking\Application\ReadModel\ServiceReadModelInterface;
use App\Booking\Application\ReadModel\ServiceView;

/**
 * Catalogue public : services actifs, dans l'ordre d'affichage.
 */
final class ListBookableServicesHandler
{
    public function __construct(
        private readonly ServiceReadModelInterface $services,
    ) {}

    /**
     * @return list<ServiceView>
     */
    public function __invoke(ListBookableServicesQuery $query): array
    {
        return $this->services->findActive();
    }
}
