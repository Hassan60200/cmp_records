<?php

namespace App\Booking\Application\Query\GetPlanningBooking;

use App\Booking\Application\ReadModel\Planning\PlanningBookingView;
use App\Booking\Application\ReadModel\Planning\PlanningReadModelInterface;
use App\Booking\Domain\Policy\DepositPolicy;

/**
 * Une réservation sous la forme du planning admin (avec note interne et acompte à régler au studio) : réponse de
 * la saisie manuelle et de la note. Réservé aux routes admin.
 */
final class GetPlanningBookingHandler
{
    public function __construct(
        private readonly PlanningReadModelInterface $planning,
        private readonly DepositPolicy $depositPolicy,
    ) {}

    public function __invoke(GetPlanningBookingQuery $query): ?PlanningBookingView
    {
        return $this->planning->findBooking($query->number)?->withStudioDeposit($this->depositPolicy);
    }
}
