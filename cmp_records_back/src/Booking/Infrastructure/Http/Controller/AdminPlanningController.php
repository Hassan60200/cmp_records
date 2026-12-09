<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Query\GetAdminPlanning\GetAdminPlanningHandler;
use App\Booking\Application\Query\GetAdminPlanning\GetAdminPlanningQuery;
use App\Booking\Application\ReadModel\Planning\PlanningDayView;
use App\Booking\Domain\ValueObject\PlanningPeriod;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Http\AvailabilityJson;
use App\Booking\Infrastructure\Http\PlanningJson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Planning du studio : GET /admin/planning?from=YYYY-MM-DD&to=YYYY-MM-DD (bornes incluses, heure de Paris,
 * 62 jours au plus ; défaut : semaine courante du lundi au dimanche). Format invalide, to < from ou plus de 62 jours
 * → 400 {"message"} (InvalidPlanningPeriodException → BookingExceptionSubscriber).
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminPlanningController extends AbstractController
{
    #[Route('/admin/planning', name: 'admin_planning', methods: ['GET'])]
    public function __invoke(Request $request, GetAdminPlanningHandler $getPlanning, StudioClock $clock): JsonResponse
    {
        $dates = [];
        foreach (['from', 'to'] as $param) {
            $value = $request->query->all()[$param] ?? null;
            if (null === $value || '' === $value) {
                $dates[$param] = null;

                continue;
            }
            $date = \is_string($value) ? AvailabilityJson::parseDay($value) : null;
            if (null === $date) {
                return new JsonResponse(
                    ['message' => sprintf('Le paramètre "%s" doit être une date au format AAAA-MM-JJ.', $param)],
                    Response::HTTP_BAD_REQUEST,
                );
            }
            $dates[$param] = $date;
        }

        $planning = $getPlanning(new GetAdminPlanningQuery($dates['from'], $dates['to'], $clock->now()));

        return new JsonResponse([
            'period' => [
                'from' => $planning->from->format('Y-m-d'),
                'to' => $planning->to->format('Y-m-d'),
                'timezone' => StudioClock::TIMEZONE,
                'maxDays' => PlanningPeriod::MAX_DAYS,
            ],
            'bookings' => array_map(PlanningJson::booking(...), $planning->bookings),
            'closures' => array_map(AvailabilityJson::closure(...), $planning->closures),
            'days' => array_map(static fn (PlanningDayView $d): array => ['date' => $d->date->format('Y-m-d')] + PlanningJson::figures($d->figures), $planning->days),
            'totals' => PlanningJson::figures($planning->totals),
        ]);
    }
}
