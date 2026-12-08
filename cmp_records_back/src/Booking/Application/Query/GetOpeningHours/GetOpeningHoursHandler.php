<?php

namespace App\Booking\Application\Query\GetOpeningHours;

use App\Booking\Application\ReadModel\OpeningDayView;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;

final class GetOpeningHoursHandler
{
    public function __construct(
        private readonly OpeningHoursRepositoryInterface $openingHours,
    ) {}

    /**
     * @return list<OpeningDayView> du lundi au dimanche
     */
    public function __invoke(GetOpeningHoursQuery $query): array
    {
        return array_map(OpeningDayView::fromEntity(...), $this->openingHours->get()->all());
    }
}
