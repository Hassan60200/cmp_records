<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\AnnotateBooking\AnnotateBookingCommand;
use App\Booking\Application\Command\AnnotateBooking\AnnotateBookingHandler;
use App\Booking\Application\Command\CreateBookingByAdmin\CreateBookingByAdminCommand;
use App\Booking\Application\Command\CreateBookingByAdmin\CreateBookingByAdminHandler;
use App\Booking\Application\Query\GetBooking\GetBookingHandler;
use App\Booking\Application\Query\GetBooking\GetBookingQuery;
use App\Booking\Application\Query\GetPlanningBooking\GetPlanningBookingHandler;
use App\Booking\Application\Query\GetPlanningBooking\GetPlanningBookingQuery;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsHandler;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsQuery;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Infrastructure\Http\AvailabilityJson;
use App\Booking\Infrastructure\Http\PlanningJson;
use App\Booking\Infrastructure\Http\ServiceJson;
use App\Shared\Domain\ValueObject\UserId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Réservations côté studio (ROLE_ADMIN). La note interne n'est renvoyée que par les routes du planning
 * (GET /admin/planning, POST /admin/bookings, PATCH /admin/bookings/{id}/note), pas par GET /admin/bookings, dont la
 * vue (BookingView) est partagée avec les routes client.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminBookingController extends AbstractController
{
    private const CREATE_FIELDS = ['customerId', 'service', 'startAt', 'endAt', 'override'];

    // Nom de route conservé tel qu'il était généré par l'ancien AdminController (préfixe "app_admin")
    #[Route('/admin/bookings', name: 'app_adminapp_admin_booking', methods: ['GET'])]
    public function list(ListAllBookingsHandler $listAllBookings): JsonResponse
    {
        return new JsonResponse(array_map(static fn (BookingView $b) => [
            'id' => $b->number,
            'startAt' => $b->startAt->format('Y-m-d H:i:s'),
            'endAt' => $b->endAt->format('Y-m-d H:i:s'),
            'totalTime' => $b->totalTime,
            'createdAt' => $b->createdAt->format('Y-m-d H:i:s'),
            'status' => $b->status->value,
            'cancelledAt' => $b->cancelledAt?->format('Y-m-d H:i:s'),
            'user' => [
                'id' => $b->customer?->id,
                'firstName' => $b->customer?->firstName,
                'lastName' => $b->customer?->lastName,
                'email' => $b->customer?->email,
            ],
            'service' => ServiceJson::ofBooking($b),
            // Prix figé à la réservation (centimes TTC) ; null si le service était sans tarif
            'priceCents' => $b->priceCents,
        ], $listAllBookings(new ListAllBookingsQuery())));
    }

    /**
     * Saisie manuelle : {"customerId": int, "service": slug, "startAt": "YYYY-MM-DDTHH:mm:ss", "endAt": …,
     * "override"?: bool}. 201 : {message} + la réservation sous la forme du planning (status "confirmed",
     * origin "admin", deposit "due_at_studio" si un acompte est dû). 400 corps invalide ou règle de réservation,
     * 404 client inconnu ou supprimé, 409 chevauchement (même avec override), 503 verrou indisponible.
     * Pas de limitation de débit (RateLimitSubscriber ne vise que POST /api/bookings).
     */
    #[Route('/admin/bookings', name: 'admin_booking_create', methods: ['POST'])]
    public function create(Request $request, CreateBookingByAdminHandler $createBooking, GetPlanningBookingHandler $getBooking): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || array_is_list($data) && [] !== $data) {
            return self::badRequest('Corps JSON invalide : un objet est attendu.');
        }
        $unknown = array_diff(array_keys($data), self::CREATE_FIELDS);
        if ([] !== $unknown) {
            return self::badRequest(sprintf('Champ(s) inconnu(s) : %s. Champs acceptés : %s.', implode(', ', $unknown), implode(', ', self::CREATE_FIELDS)));
        }

        $customerId = $data['customerId'] ?? null;
        if (!\is_int($customerId) || $customerId <= 0) {
            return self::badRequest('Le champ "customerId" est obligatoire et doit être un entier positif (id du client).');
        }
        $service = $data['service'] ?? null;
        $serviceSlug = \is_string($service) && '' !== $service ? ServiceJson::slugFromReference($service) : null;
        if (null === $serviceSlug) {
            return self::badRequest('Le champ "service" est obligatoire et doit être le slug d\'un service (ex. "recording").');
        }
        $start = \is_string($data['startAt'] ?? null) ? AvailabilityJson::parseDateTime($data['startAt']) : null;
        $end = \is_string($data['endAt'] ?? null) ? AvailabilityJson::parseDateTime($data['endAt']) : null;
        if (null === $start || null === $end) {
            return self::badRequest('"startAt" et "endAt" sont obligatoires, au format AAAA-MM-JJTHH:mm:ss (heure de Paris).');
        }
        // Booléen strict : "true", 1… ne valent pas dérogation
        $override = $data['override'] ?? false;
        if (!\is_bool($override)) {
            return self::badRequest('Le champ "override" doit être un booléen (true pour déroger aux horaires d\'ouverture).');
        }

        $created = $createBooking(new CreateBookingByAdminCommand(UserId::fromInt($customerId), $serviceSlug, $start, $end, $override));
        $view = $getBooking(new GetPlanningBookingQuery($created->number)) ?? throw new BookingNotFoundException();

        return new JsonResponse(['message' => 'Réservation enregistrée et confirmée.'] + PlanningJson::booking($view), Response::HTTP_CREATED);
    }

    /**
     * Note interne : {"note": string|null} ; null, "" ou espaces : effacement ; 1000 caractères au plus (400 sinon).
     * 200 {id, internalNote} ; 404 réservation inconnue. Jamais visible du client.
     */
    #[Route('/admin/bookings/{id}/note', name: 'admin_booking_note', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function annotate(int $id, Request $request, GetBookingHandler $getBooking, AnnotateBookingHandler $annotate): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\array_key_exists('note', $data)) {
            return self::badRequest('Corps attendu : {"note": "texte"} ou {"note": null} pour effacer la note.');
        }
        if (null !== $data['note'] && !\is_string($data['note'])) {
            return self::badRequest('Le champ "note" doit être une chaîne ou null.');
        }

        $booking = $getBooking(new GetBookingQuery($id)) ?? throw new BookingNotFoundException();
        $note = $annotate(new AnnotateBookingCommand($booking->id, $data['note']));

        return new JsonResponse(['id' => $booking->number, 'internalNote' => $note]);
    }

    private static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
