<?php

namespace App\Controller;

use App\Entity\User;
use App\Exception\ValidationFailedException;
use App\Service\UserManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


final class UserController extends AbstractController
{
    public function __construct(private readonly UserManager $userManager)
    {
    }

    #[Route('/api/user/{id}', name: 'api_user_edit', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function editUser(int $id, Request $request): JsonResponse
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();
        // Un client ne modifie que son propre profil (sinon : changement d'e-mail + "mot de passe oublié" = prise de compte)
        if ($currentUser->getId() !== $id && !$this->isGranted('ROLE_ADMIN')) {
            return $this->json(['message' => 'Access denied.'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);

        if (!\is_array($data) || [] === $data) {
            return $this->json(['message' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->userManager->editUser($id, $data);
        } catch (ValidationFailedException $e) {
            return $this->json(['message' => $e->getMessage(), 'errors' => $e->getErrors()], Response::HTTP_BAD_REQUEST);
        } catch (\InvalidArgumentException $e) {
            // Messages issus des contraintes de validation : sûrs à renvoyer
            return $this->json(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return $this->json(['message' => 'User updated successfully'], Response::HTTP_OK);
    }

}
