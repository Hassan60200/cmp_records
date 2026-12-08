<?php

namespace App\User\Infrastructure\Http\Controller;

use App\User\Application\Query\ListUsersForAdmin\ListUsersForAdminHandler;
use App\User\Application\Query\ListUsersForAdmin\ListUsersForAdminQuery;
use App\User\Application\ReadModel\AdminUserList\AdminUserView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    // Nom de route conservé tel qu'il était généré par l'ancien AdminController (préfixe "app_admin")
    #[Route('/admin/users', name: 'app_adminapp_admin_user', methods: ['GET'])]
    public function __invoke(ListUsersForAdminHandler $listUsers): JsonResponse
    {
        // Champs historiques d'abord (ordre inchangé), puis date d'inscription ("Y-m-d H:i:s" comme les autres
        // listes admin, null si inconnue) et nombres de réservations (non annulées / annulées)
        return new JsonResponse(array_map(static fn (AdminUserView $u) => [
            'id' => $u->id,
            'email' => $u->email,
            'firstName' => $u->firstName,
            'lastName' => $u->lastName,
            'roles' => $u->roles,
            'cellPhone' => $u->cellPhone,
            'createdAt' => $u->createdAt?->format('Y-m-d H:i:s'),
            'bookingsCount' => $u->bookingsCount,
            'cancelledBookingsCount' => $u->cancelledBookingsCount,
        ], $listUsers(new ListUsersForAdminQuery())));
    }
}
