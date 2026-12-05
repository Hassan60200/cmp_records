<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\CancelBookingByCustomer\CancelBookingByCustomerCommand;
use App\Booking\Application\Command\CancelBookingByCustomer\CancelBookingByCustomerHandler;
use App\Booking\Application\Command\CreateBooking\CreateBookingCommand;
use App\Booking\Application\Command\CreateBooking\CreateBookingHandler;
use App\Booking\Application\Query\GetBooking\GetBookingHandler;
use App\Booking\Application\Query\GetBooking\GetBookingQuery;
use App\Booking\Application\Query\ListBusySlots\ListBusySlotsHandler;
use App\Booking\Application\Query\ListBusySlots\ListBusySlotsQuery;
use App\Booking\Application\Query\ListUserBookings\ListUserBookingsHandler;
use App\Booking\Application\Query\ListUserBookings\ListUserBookingsQuery;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Http\ServiceCatalog;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Routes de réservation sous /api. Contrôleur fin : valide l'entrée HTTP, appelle le cas d'usage,
 * formate la réponse. Les exceptions du domaine sont traduites par BookingExceptionSubscriber
 * (400 créneau invalide/passé, 404 client ou réservation inconnus, 403 réservation d'un autre client,
 * 409 créneau déjà pris / réservation déjà annulée / annulation à moins de 48 h).
 */
#[Route('/api')]
final class BookingController extends AbstractController
{
    private const API_DATE_FORMAT = 'Y-m-d\TH:i:s';
    // Le front envoie l'heure locale du studio, sans fuseau
    private const STUDIO_TIMEZONE = 'Europe/Paris';

    #[Route('/bookings', name: 'api_booking_create', methods: ['POST'])]
    public function create(Request $request, CreateBookingHandler $createBooking, ServiceCatalog $catalog): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->badRequest('Invalid JSON body.');
        }

        foreach (['startAt', 'endAt'] as $field) {
            if (!isset($data[$field]) || !\is_string($data[$field]) || '' === $data[$field]) {
                return $this->badRequest(sprintf('"%s" is required and must be a string.', $field));
            }
        }
        if (!isset($data['service']) || (!\is_string($data['service']) && !\is_int($data['service']))) {
            return $this->badRequest('"service" must be a string or an integer.');
        }

        $service = $catalog->fromValueOrId($data['service']);
        if (!$service instanceof ServiceType) {
            $allowed = array_map(static fn (array $a) => "{$a['id']} ({$a['value']})", $catalog->allowed());

            return $this->badRequest('Invalid "service". Allowed: '.implode(', ', $allowed));
        }

        // Format strict attendu du front : "YYYY-MM-DDTHH:mm:ss" (pas de "+10 years" ni "now")
        $timezone = new \DateTimeZone(self::STUDIO_TIMEZONE);
        $start = \DateTimeImmutable::createFromFormat('!'.self::API_DATE_FORMAT, $data['startAt'], $timezone);
        $end = \DateTimeImmutable::createFromFormat('!'.self::API_DATE_FORMAT, $data['endAt'], $timezone);
        if (!$start || !$end) {
            return $this->badRequest('Invalid "startAt" or "endAt" datetime (expected YYYY-MM-DDTHH:mm:ss).');
        }

        // Le client est toujours l'utilisateur du JWT : une clé "user" envoyée dans le body est ignorée.
        $created = $createBooking(new CreateBookingCommand($this->currentUserId(), $start, $end, $service));

        return new JsonResponse([
            'message' => 'Booking created',
            'id' => $created->number,
        ], Response::HTTP_CREATED);
    }

    /**
     * Annulation par le client de sa propre réservation ({id} = numéro de réservation), au plus tard 48 h
     * avant le début de la séance. 200 avec le nouveau statut ; 403 réservation d'un autre client (admin compris :
     * le studio annule via DELETE /api/bookings/{id}) ; 404 inconnue ; 409 déjà annulée ou à moins de 48 h.
     */
    #[Route('/bookings/{id}/cancel', name: 'api_booking_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(int $id, GetBookingHandler $getBooking, CancelBookingByCustomerHandler $cancelBooking, StudioClock $clock): JsonResponse
    {
        $customerId = $this->currentUserId();
        $view = $getBooking(new GetBookingQuery($id)) ?? throw new BookingNotFoundException();

        $now = $clock->now();
        $cancelBooking(new CancelBookingByCustomerCommand($view->id, $customerId, $now));

        return new JsonResponse([
            'message' => 'Booking cancelled',
            'id' => $view->number,
            'status' => BookingStatus::CANCELLED->value,
            'cancelledAt' => $now->format('Y-m-d H:i:s'),
        ]);
    }

    #[Route('/bookings/user/{userId}', name: 'api_booking_get', requirements: ['userId' => '\d+'], methods: ['GET'])]
    public function listForUser(int $userId, ListUserBookingsHandler $listUserBookings): JsonResponse
    {
        if ($this->currentUserId()->toInt() !== $userId && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['message' => 'Access denied.'], Response::HTTP_FORBIDDEN);
        }
        if ($userId <= 0) {
            return new JsonResponse(['error' => 'User not found'], Response::HTTP_NOT_FOUND);
        }

        $bookings = $listUserBookings(new ListUserBookingsQuery(UserId::fromInt($userId)));

        return new JsonResponse(array_map(static fn (BookingView $b) => [
            'id' => $b->number,
            'startAt' => $b->startAt->format('Y-m-d H:i:s'),
            'endAt' => $b->endAt->format('Y-m-d H:i:s'),
            'totalTime' => $b->totalTime,
            'createdAt' => $b->createdAt->format('Y-m-d H:i:s'),
            'updatedAt' => $b->updatedAt?->format('Y-m-d H:i:s'),
            'status' => $b->status->value,
            'cancelledAt' => $b->cancelledAt?->format('Y-m-d H:i:s'),
            'service' => [
                'name' => $b->service->name,
            ],
        ], $bookings));
    }

    /**
     * Créneaux déjà pris, pour griser le calendrier. Public : aucune donnée client n'est renvoyée.
     * Paramètres optionnels : ?from=YYYY-MM-DD&to=YYYY-MM-DD (par défaut : aujourd'hui → +3 mois).
     */
    #[Route('/booking/slots', name: 'api_booking_slots', methods: ['GET'])]
    public function busySlots(Request $request, ListBusySlotsHandler $listBusySlots): JsonResponse
    {
        $from = $this->parseDay($request->query->get('from')) ?? new \DateTimeImmutable('today');
        $to = $this->parseDay($request->query->get('to')) ?? $from->modify('+3 months');

        try {
            $query = new ListBusySlotsQuery($from, $to);
        } catch (\InvalidArgumentException $e) {
            return $this->badRequest($e->getMessage());
        }

        return new JsonResponse(array_map(static fn (TimeSlot $slot) => [
            'startAt' => $slot->getStartAt()->format(self::API_DATE_FORMAT),
            'endAt' => $slot->getEndAt()->format(self::API_DATE_FORMAT),
        ], $listBusySlots($query)));
    }

    #[Route('/booking/services', name: 'api_service_booking', methods: ['GET'])]
    public function services(ServiceCatalog $catalog): JsonResponse
    {
        return new JsonResponse($catalog->getAll());
    }

    private function currentUserId(): UserId
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            throw $this->createAccessDeniedException();
        }

        return UserId::fromInt($user->getId());
    }

    private function parseDay(?string $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date ?: null;
    }

    private function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
