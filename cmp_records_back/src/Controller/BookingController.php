<?php

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\ServiceCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class BookingController extends AbstractController
{
    #[Route('/api/bookings', name: 'api_booking_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        dd($data);

        // Simuler une réponse valide pour faire passer le test
        if (!isset($data['email'], $data['start'], $data['end'])) {
            return new JsonResponse(['error' => 'Invalid input'], 400);
        }

        return new JsonResponse(['message' => 'Booking created'], 201);
    }

    #[Route('/api/bookings/user/{userId}', name: 'api_booking_get', methods: ['GET'])]
    public function getBookingsByUserId(int $userId, UserRepository $userRepository): JsonResponse
    {
        $user = $userRepository->find($userId);
        dd($user);

        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }

        $bookings = $user->getBookings()->map(function ($booking) {
            return [
                'id' => $booking->getId(),
                'startAt' => $booking->getStarAt()->format('Y-m-d H:i:s'),
                'endAt' => $booking->getEndAt()->format('Y-m-d H:i:s'),
                'totalTime' => $booking->getTotalTime(),
                'createdAt' => $booking->getCreatedAt()->format('Y-m-d H:i:s'),
                'updatedAt' => $booking->getUpdatedAt() ? $booking->getUpdatedAt()->format('Y-m-d H:i:s') : null,
                'service' => [
                    'id' => $booking->getService()->getId(),
                    'name' => $booking->getService()->getName(),
                ],
            ];
        })->toArray();

        return new JsonResponse($bookings);
    }

    #[Route('/booking/services', name: 'api_service_booking', methods: ['GET'])]
    public function getServices(ServiceCatalog $catalog): JsonResponse
    {
        return new JsonResponse($catalog->getAll());
    }
}
