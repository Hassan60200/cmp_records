<?php

namespace App\User\Infrastructure\Http\Controller;

use App\User\Application\Query\ListUsers\ListUsersHandler;
use App\User\Application\Query\ListUsers\ListUsersQuery;
use App\User\Application\ReadModel\UserView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    // Nom de route conservé tel qu'il était généré par l'ancien AdminController (préfixe "app_admin")
    #[Route('/admin/users', name: 'app_adminapp_admin_user', methods: ['GET'])]
    public function __invoke(ListUsersHandler $listUsers): JsonResponse
    {
        return new JsonResponse(array_map(static fn (UserView $u) => [
            'id' => $u->id,
            'email' => $u->email,
            'firstName' => $u->firstName,
            'lastName' => $u->lastName,
            'roles' => $u->roles,
            'cellPhone' => $u->cellPhone,
        ], $listUsers(new ListUsersQuery())));
    }
}
