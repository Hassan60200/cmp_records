<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\UpdateOpeningHours\UpdateOpeningHoursCommand;
use App\Booking\Application\Command\UpdateOpeningHours\UpdateOpeningHoursHandler;
use App\Booking\Application\Query\GetOpeningHours\GetOpeningHoursHandler;
use App\Booking\Application\Query\GetOpeningHours\GetOpeningHoursQuery;
use App\Booking\Application\ReadModel\OpeningDayView;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Http\AvailabilityJson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Semaine type du studio. PUT remplace les 7 jours d'un coup ; heures incohérentes → 400 via BookingExceptionSubscriber.
 * Les réservations existantes ne sont pas touchées par un changement d'horaires.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminOpeningHoursController extends AbstractController
{
    #[Route('/admin/opening-hours', name: 'admin_opening_hours', methods: ['GET'])]
    public function show(GetOpeningHoursHandler $getOpeningHours): JsonResponse
    {
        return self::respond($getOpeningHours(new GetOpeningHoursQuery()));
    }

    /**
     * Corps attendu : {"days": [{"dayOfWeek": 1, "open": true, "opensAt": "09:00", "closesAt": "22:00"}, … 7 jours]}.
     */
    #[Route('/admin/opening-hours', name: 'admin_opening_hours_update', methods: ['PUT'])]
    public function update(Request $request, UpdateOpeningHoursHandler $updateOpeningHours): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_array($data['days'] ?? null) || !array_is_list($data['days'])) {
            return self::badRequest('Le champ "days" est obligatoire et doit être une liste des 7 jours de la semaine.');
        }

        $days = [];
        foreach ($data['days'] as $index => $day) {
            if (!\is_array($day)
                || !\is_int($day['dayOfWeek'] ?? null)
                || !\is_bool($day['open'] ?? null)
                || !\is_string($day['opensAt'] ?? null)
                || !\is_string($day['closesAt'] ?? null)
            ) {
                return self::badRequest(sprintf(
                    'Jour n°%d invalide : attendu {"dayOfWeek": 1-7, "open": booléen, "opensAt": "HH:MM", "closesAt": "HH:MM"}.',
                    $index + 1,
                ));
            }
            $days[] = ['dayOfWeek' => $day['dayOfWeek'], 'open' => $day['open'], 'opensAt' => $day['opensAt'], 'closesAt' => $day['closesAt']];
        }

        return self::respond($updateOpeningHours(new UpdateOpeningHoursCommand($days)));
    }

    /**
     * @param list<OpeningDayView> $days
     */
    private static function respond(array $days): JsonResponse
    {
        return new JsonResponse([
            'timezone' => StudioClock::TIMEZONE,
            'slotMinutes' => BookableSlotPolicy::GRID_MINUTES,
            'days' => array_map(AvailabilityJson::openingDay(...), $days),
        ]);
    }

    private static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
