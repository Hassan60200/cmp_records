<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Query\GetStudioAvailability\GetStudioAvailabilityHandler;
use App\Booking\Application\Query\GetStudioAvailability\GetStudioAvailabilityQuery;
use App\Booking\Application\ReadModel\DayAvailabilityView;
use App\Booking\Application\ReadModel\StudioClosureView;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Http\AvailabilityJson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Horaires et fermetures du studio, pour construire le calendrier public :
 * GET /api/booking/availability?from=YYYY-MM-DD&to=YYYY-MM-DD (bornes incluses, heure de Paris, 3 mois au plus ;
 * défaut : aujourd'hui → veille du même jour dans 3 mois). Public : ni id ni commentaire des fermetures.
 * Les créneaux déjà réservés restent servis par GET /api/booking/slots.
 */
final class StudioAvailabilityController extends AbstractController
{
    #[Route('/api/booking/availability', name: 'api_booking_availability', methods: ['GET'])]
    public function __invoke(Request $request, GetStudioAvailabilityHandler $getAvailability, StudioClock $clock): JsonResponse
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

        $availability = $getAvailability(new GetStudioAvailabilityQuery($dates['from'], $dates['to'], $clock->now()));

        return new JsonResponse([
            'period' => [
                'from' => $availability->from->format('Y-m-d'),
                'to' => $availability->to->format('Y-m-d'),
                'timezone' => StudioClock::TIMEZONE,
            ],
            'slotMinutes' => BookableSlotPolicy::GRID_MINUTES,
            'openingHours' => array_map(AvailabilityJson::openingDay(...), $availability->openingHours),
            'days' => array_map(static fn (DayAvailabilityView $d): array => [
                'date' => $d->date->format('Y-m-d'),
                'dayOfWeek' => $d->day->value,
                'open' => $d->open,
                'opensAt' => $d->opensAt,
                'closesAt' => $d->closesAt,
            ], $availability->days),
            'closures' => array_map(static fn (StudioClosureView $c): array => [
                'startAt' => $c->startAt->format(AvailabilityJson::DATETIME_FORMAT),
                'endAt' => $c->endAt->format(AvailabilityJson::DATETIME_FORMAT),
                'allDay' => $c->allDay,
                'reason' => $c->reason->value,
                'reasonLabel' => $c->reason->label(),
            ], $availability->closures),
        ]);
    }
}
