<?php

namespace App\Controller;

use App\Service\UserManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;


final class UserController extends AbstractController
{
    public function __construct(private readonly UserManager $userManager)
    {
    }

    #[Route('api/user/{id}', name: 'api_user_edit', methods: ['PATCH'])]
    public function editUser(int $id, Request $request)
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(['message' => 'Invalid data'], 400);
        }

        try {
            $this->userManager->editUser($id, $data);
            return $this->json(['message' => 'User updated successfully'], 200);
        } catch (\Exception $e) {
            return $this->json(['message' => $e->getMessage()], 400);
        }
    }

}
