<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Query\ListAllBookings\ListAllBookingsHandler;
use App\Booking\Application\Query\ListAllBookings\ListAllBookingsQuery;
use App\Booking\Application\ReadModel\BookingView;
use App\Booking\Infrastructure\Http\ServiceJson;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminBookingController extends AbstractController
{
    // Nom de route conservé tel qu'il était généré par l'ancien AdminController (préfixe "app_admin")
    #[Route('/admin/bookings', name: 'app_adminapp_admin_booking', methods: ['GET'])]
    public function __invoke(ListAllBookingsHandler $listAllBookings): JsonResponse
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
}
