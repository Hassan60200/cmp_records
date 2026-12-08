<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\CreateStudioClosure\CreateStudioClosureCommand;
use App\Booking\Application\Command\CreateStudioClosure\CreateStudioClosureHandler;
use App\Booking\Application\Command\DeleteStudioClosure\DeleteStudioClosureCommand;
use App\Booking\Application\Command\DeleteStudioClosure\DeleteStudioClosureHandler;
use App\Booking\Application\Query\ListStudioClosures\ListStudioClosuresHandler;
use App\Booking\Application\Query\ListStudioClosures\ListStudioClosuresQuery;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Http\AvailabilityJson;
use App\Booking\Infrastructure\Http\ServiceJson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Fermetures exceptionnelles du studio. Période incohérente ou passée → 400, id inconnu ou non UUID → 404
 * (BookingExceptionSubscriber). Créer une fermeture n'annule aucune réservation : la réponse liste les
 * réservations confirmées concernées, que l'admin annule s'il le souhaite (DELETE /api/bookings/{id}).
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminStudioClosureController extends AbstractController
{
    #[Route('/admin/closures', name: 'admin_closures', methods: ['GET'])]
    public function list(ListStudioClosuresHandler $listClosures): JsonResponse
    {
        return new JsonResponse(array_map(AvailabilityJson::closure(...), $listClosures(new ListStudioClosuresQuery())));
    }

    /**
     * Corps attendu :
     *  - journées entières : {"allDay": true, "startDate": "2026-12-24", "endDate": "2026-12-26", "reason": "vacation", "comment": "…"}
     *    (endDate inclus, facultatif : même jour que startDate) ;
     *  - période horaire : {"allDay": false, "startAt": "2026-12-24T14:00:00", "endAt": "2026-12-24T18:00:00", "reason": "maintenance"}.
     */
    #[Route('/admin/closures', name: 'admin_closure_create', methods: ['POST'])]
    public function create(Request $request, CreateStudioClosureHandler $createClosure, StudioClock $clock): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return self::badRequest('Corps JSON invalide.');
        }

        $allDay = $data['allDay'] ?? false;
        if (!\is_bool($allDay)) {
            return self::badRequest('Le champ "allDay" doit être un booléen.');
        }

        $reason = \is_string($data['reason'] ?? null) ? ClosureReason::tryFrom($data['reason']) : null;
        if (null === $reason) {
            return self::badRequest(sprintf(
                'Le champ "reason" est obligatoire, parmi : %s.',
                implode(', ', array_map(static fn (ClosureReason $r) => $r->value, ClosureReason::cases())),
            ));
        }

        $comment = $data['comment'] ?? null;
        if (null !== $comment && !\is_string($comment)) {
            return self::badRequest('Le champ "comment" doit être une chaîne.');
        }

        if ($allDay) {
            $start = \is_string($data['startDate'] ?? null) ? AvailabilityJson::parseDay($data['startDate']) : null;
            $endValue = $data['endDate'] ?? $data['startDate'] ?? null;
            $end = \is_string($endValue) ? AvailabilityJson::parseDay($endValue) : null;
            if (null === $start || null === $end) {
                return self::badRequest('Pour une fermeture sur journées entières, "startDate" (et "endDate" facultatif) sont attendus au format AAAA-MM-JJ.');
            }
        } else {
            $start = \is_string($data['startAt'] ?? null) ? AvailabilityJson::parseDateTime($data['startAt']) : null;
            $end = \is_string($data['endAt'] ?? null) ? AvailabilityJson::parseDateTime($data['endAt']) : null;
            if (null === $start || null === $end) {
                return self::badRequest('"startAt" et "endAt" sont attendus au format AAAA-MM-JJTHH:mm:ss.');
            }
        }

        $created = $createClosure(new CreateStudioClosureCommand($start, $end, $allDay, $reason, $comment, $clock->now()));

        return new JsonResponse([
            'closure' => AvailabilityJson::closure($created->closure),
            // Même forme que GET /admin/bookings
            'conflictingBookings' => array_map(static fn (BookingView $b): array => [
                'id' => $b->number,
                'startAt' => $b->startAt->format('Y-m-d H:i:s'),
                'endAt' => $b->endAt->format('Y-m-d H:i:s'),
                'totalTime' => $b->totalTime,
                'status' => $b->status->value,
                'user' => [
                    'id' => $b->customer?->id,
                    'firstName' => $b->customer?->firstName,
                    'lastName' => $b->customer?->lastName,
                    'email' => $b->customer?->email,
                ],
                'service' => ServiceJson::ofBooking($b),
                'priceCents' => $b->priceCents,
            ], $created->conflictingBookings),
        ], Response::HTTP_CREATED);
    }

    #[Route('/admin/closures/{id}', name: 'admin_closure_delete', methods: ['DELETE'])]
    public function delete(string $id, DeleteStudioClosureHandler $deleteClosure): Response
    {
        $deleteClosure(new DeleteStudioClosureCommand($id));

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
