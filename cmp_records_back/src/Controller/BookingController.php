<?php

namespace App\Controller;

use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Dto\CreateBookingDto;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\UserRepository;
use App\Service\BookingService;
use App\Service\ServiceCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Toutes les routes sont sous /api : une seule exposition par endpoint
 * (avant, chaque route existait aussi sans préfixe et contournait l'access_control).
 */
#[Route('/api')]
class BookingController extends AbstractController
{
    public function __construct(
        private readonly BookingService $bookingService,
    )
    {
    }

    #[Route('/bookings', name: 'api_booking_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['message' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            // Le client est toujours l'utilisateur du JWT : une clé "user" envoyée dans le body est ignorée.
            $booking = $this->bookingService->create(CreateBookingDto::fromArray($data), $user);
        } catch (SlotAlreadyTakenException) {
            return new JsonResponse(['message' => 'Ce créneau est déjà réservé.'], Response::HTTP_CONFLICT);
        } catch (\InvalidArgumentException $e) {
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'message' => 'Booking created',
            'id' => $booking->getId(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/bookings/user/{userId}', name: 'api_booking_get', requirements: ['userId' => '\d+'], methods: ['GET'])]
    public function getBookingsByUserId(int $userId, UserRepository $userRepository): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        if ($currentUser->getId() !== $userId && !$this->isGranted('ROLE_ADMIN')) {
            return new JsonResponse(['message' => 'Access denied.'], Response::HTTP_FORBIDDEN);
        }

        $user = $userRepository->find($userId);

        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }

        $bookings = $user->getBookings()->map(function ($booking) {
            return [
                'id' => $booking->getId(),
                'startAt' => $booking->getStartAt()->format('Y-m-d H:i:s'),
                'endAt' => $booking->getEndAt()->format('Y-m-d H:i:s'),
                'totalTime' => $booking->getTotalTime(),
                'createdAt' => $booking->getCreatedAt()->format('Y-m-d H:i:s'),
                'updatedAt' => $booking->getUpdatedAt() ? $booking->getUpdatedAt()->format('Y-m-d H:i:s') : null,
                'service' => [
                    'name' => $booking->getService()->name,
                ],
            ];
        })->toArray();

        return new JsonResponse(array_values($bookings));
    }

    /**
     * Créneaux déjà pris, pour griser le calendrier. Public : aucune donnée client n'est renvoyée.
     * Paramètres optionnels : ?from=YYYY-MM-DD&to=YYYY-MM-DD (par défaut : aujourd'hui → +3 mois).
     */
    #[Route('/booking/slots', name: 'api_booking_slots', methods: ['GET'])]
    public function getBusySlots(Request $request, BookingRepository $bookingRepository): JsonResponse
    {
        $from = $this->parseDay($request->query->get('from')) ?? new \DateTimeImmutable('today');
        $to = $this->parseDay($request->query->get('to')) ?? $from->modify('+3 months');

        if ($to <= $from || $from->diff($to)->days > 366) {
            return new JsonResponse(['message' => 'Invalid range: "to" must be after "from", max 1 year.'], Response::HTTP_BAD_REQUEST);
        }

        $slots = array_map(
            static fn (array $slot) => [
                'startAt' => $slot['startAt']->format('Y-m-d\TH:i:s'),
                'endAt' => $slot['endAt']->format('Y-m-d\TH:i:s'),
            ],
            $bookingRepository->findBusySlots($from, $to)
        );

        return new JsonResponse($slots);
    }

    #[Route('/booking/services', name: 'api_service_booking', methods: ['GET'])]
    public function getServices(ServiceCatalog $catalog): JsonResponse
    {
        return new JsonResponse($catalog->getAll());
    }

    private function parseDay(?string $value): ?\DateTimeImmutable
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date ?: null;
    }
}
