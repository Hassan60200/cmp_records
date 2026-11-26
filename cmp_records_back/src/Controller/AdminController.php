<?php

namespace App\Controller;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * GET /admin/bookings est servi par App\Booking\Infrastructure\Http\Controller\AdminBookingController.
 */
#[Route('/admin', name: 'app_admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    #[Route('/users', name: 'app_admin_user', methods: ['GET'])]
    public function users()
    {
        $users =  $this->userRepository->findAll();
        return new JsonResponse(
            array_map(
                fn($user) => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'firstName' => $user->getFirstName(),
                    'lastName' => $user->getLastName(),
                    'roles' => $user->getRoles(),
                    'cellPhone' => $user->getCellPhone(),
                ],
                $users
            ),
            Response::HTTP_OK
        );
    }
}
