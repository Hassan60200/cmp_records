<?php

namespace App\User\Infrastructure\Http\Controller;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\UpdateProfile\UpdateProfileCommand;
use App\User\Application\Command\UpdateProfile\UpdateProfileHandler;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Infrastructure\Security\SecurityUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    private const EDITABLE_FIELDS = ['firstName', 'lastName', 'email', 'cellPhone'];

    #[Route('/api/user/{id}', name: 'api_user_edit', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function editUser(int $id, Request $request, UpdateProfileHandler $updateProfile): JsonResponse
    {
        $currentUser = $this->getUser();
        // Un client ne modifie que son propre profil (sinon : changement d'e-mail + "mot de passe oublié" = prise de compte)
        if (!$currentUser instanceof SecurityUser || ($currentUser->getId() !== $id && !$this->isGranted('ROLE_ADMIN'))) {
            return new JsonResponse(['message' => 'Access denied.'], Response::HTTP_FORBIDDEN);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || [] === $data) {
            return new JsonResponse(['message' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }
        foreach (self::EDITABLE_FIELDS as $field) {
            if (isset($data[$field]) && !\is_string($data[$field])) {
                return new JsonResponse(['message' => sprintf('"%s" must be a string.', $field)], Response::HTTP_BAD_REQUEST);
            }
        }

        try {
            if ($id < 1) {
                throw new UserNotFoundException();
            }
            $updateProfile(new UpdateProfileCommand(
                userId: UserId::fromInt($id),
                firstName: $data['firstName'] ?? null,
                lastName: $data['lastName'] ?? null,
                email: $data['email'] ?? null,
                cellPhone: $data['cellPhone'] ?? null,
            ));
        } catch (UserNotFoundException $e) {
            // Contrat historique de cette route : 400 (et non 404) si l'utilisateur n'existe pas
            return new JsonResponse(['message' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(['message' => 'User updated successfully'], Response::HTTP_OK);
    }
}
