<?php

namespace App\Booking\Application\Query\GetAdminPlanning;

use App\Booking\Application\ReadModel\Planning\PlanningBookingView;
use App\Booking\Application\ReadModel\Planning\PlanningDayView;
use App\Booking\Application\ReadModel\Planning\PlanningFigures;
use App\Booking\Application\ReadModel\Planning\PlanningReadModelInterface;
use App\Booking\Application\ReadModel\Planning\PlanningView;
use App\Booking\Domain\Exception\InvalidPlanningPeriodException;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\PlanningPeriod;
use App\Booking\Domain\ValueObject\StudioWallClock;

/**
 * Planning admin d'une période (62 jours au plus, bornes incluses) : réservations (tous statuts), fermetures et
 * récapitulatif par jour. Deux requêtes SQL quelle que soit la période ; le récapitulatif est calculé en PHP à partir
 * des réservations déjà lues (rattachement au jour de début de séance, heure murale de Paris).
 */
final class GetAdminPlanningHandler
{
    public function __construct(
        private readonly PlanningReadModelInterface $planning,
        private readonly DepositPolicy $depositPolicy,
    ) {}

    /**
     * @throws InvalidPlanningPeriodException période inversée ou de plus de 62 jours
     */
    public function __invoke(GetAdminPlanningQuery $query): PlanningView
    {
        $period = PlanningPeriod::create($query->from, $query->to, $query->today);

        $bookings = array_map(
            fn (PlanningBookingView $booking): PlanningBookingView => $booking->withStudioDeposit($this->depositPolicy),
            $this->planning->findBookings($period->from(), $period->endExclusive()),
        );

        /** @var array<string, PlanningFigures> $figures */
        $figures = [];
        foreach ($period->days() as $day) {
            $figures[$day->format('Y-m-d')] = new PlanningFigures();
        }
        $totals = new PlanningFigures();
        foreach ($bookings as $booking) {
            $day = StudioWallClock::normalize($booking->startAt)->format('Y-m-d');
            // Séance commencée la veille de la période (à cheval sur minuit, réservations historiques) : listée, pas comptée
            if (isset($figures[$day])) {
                $figures[$day]->add($booking);
                $totals->add($booking);
            }
        }

        return new PlanningView(
            $period->from(),
            $period->to(),
            $bookings,
            $this->planning->findClosures($period->from(), $period->endExclusive()),
            array_map(
                static fn (\DateTimeImmutable $day): PlanningDayView => new PlanningDayView($day, $figures[$day->format('Y-m-d')]),
                $period->days(),
            ),
            $totals,
        );
    }
}
