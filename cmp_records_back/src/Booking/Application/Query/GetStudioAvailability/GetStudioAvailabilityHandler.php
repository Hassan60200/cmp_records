<?php

namespace App\Booking\Application\Query\GetStudioAvailability;

use App\Booking\Application\ReadModel\DayAvailabilityView;
use App\Booking\Application\ReadModel\OpeningDayView;
use App\Booking\Application\ReadModel\StudioAvailabilityView;
use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Domain\Exception\InvalidAvailabilityPeriodException;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\AvailabilityPeriod;

/**
 * Horaires et fermetures d'une période (3 mois au plus), pour construire le calendrier public.
 */
final class GetStudioAvailabilityHandler
{
    public function __construct(
        private readonly OpeningHoursRepositoryInterface $openingHours,
        private readonly StudioClosureRepositoryInterface $closures,
    ) {}

    /**
     * @throws InvalidAvailabilityPeriodException si la période est inversée ou dépasse 3 mois
     */
    public function __invoke(GetStudioAvailabilityQuery $query): StudioAvailabilityView
    {
        $period = AvailabilityPeriod::create($query->from, $query->to, $query->today);
        $week = $this->openingHours->get();

        $days = array_map(static function (\DateTimeImmutable $date) use ($week): DayAvailabilityView {
            $day = $week->forDate($date);

            return new DayAvailabilityView($date, $day->getDay(), $day->isOpen(), $day->getOpensAt()->toString(), $day->getClosesAt()->toString());
        }, $period->days());

        return new StudioAvailabilityView(
            $period->from(),
            $period->to(),
            array_map(OpeningDayView::fromEntity(...), $week->all()),
            $days,
            array_map(StudioClosureView::fromEntity(...), $this->closures->findOverlapping($period->from(), $period->endExclusive())),
        );
    }
}
