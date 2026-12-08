<?php

namespace App\Booking\Application\Query\ListStudioClosures;

use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;

final class ListStudioClosuresHandler
{
    public function __construct(
        private readonly StudioClosureRepositoryInterface $closures,
    ) {}

    /**
     * @return list<StudioClosureView> toutes les fermetures (passées comprises), triées par début
     */
    public function __invoke(ListStudioClosuresQuery $query): array
    {
        return array_map(StudioClosureView::fromEntity(...), $this->closures->findAll());
    }
}
