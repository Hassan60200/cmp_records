<?php

namespace App\Controller;

use App\Exception\ValidationFailedException;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use App\Service\AuthManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class AuthController extends AbstractController
{
    public function __construct(private readonly AuthManager $authManager)
    {
    }

    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(
        Request                     $request,
        UserRepository              $userRepository,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_string($data['email'] ?? null) || !\is_string($data['password'] ?? null)) {
            return new JsonResponse(['message' => 'Email and password are required.'], Response::HTTP_BAD_REQUEST);
        }

        // Même réponse que l'e-mail existe ou non : on ne révèle pas quels comptes existent
        try {
            $token = $this->authManager->login($data['email'], $data['password']);
        } catch (AuthenticationException) {
            return new JsonResponse(['message' => 'Identifiants invalides.'], Response::HTTP_UNAUTHORIZED);
        }

        $user = $userRepository->findOneBy(['email' => $data['email']]);

        return new JsonResponse(['token' => $token, 'user' => [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'roles' => $user->getRoles(),
            'cellPhone' => $user->getCellPhone(),
        ]], Response::HTTP_OK);
    }

    #[Route('/api/registration', name: 'api_registration', methods: ['POST'])]
    public function registration(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['message' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->authManager->registration($data);
            return new JsonResponse(['message' => 'User registered successfully'], Response::HTTP_OK);
        } catch (ValidationFailedException $e) {
            return new JsonResponse(['message' => $e->getMessage(), 'errors' => $e->getErrors()], Response::HTTP_BAD_REQUEST);
        } catch (UniqueConstraintViolationException) {
            // Deux inscriptions simultanées avec le même e-mail : UniqueEntity n'a pas pu le voir
            $message = 'L\'adresse e-mail est déjà utilisée.';
            return new JsonResponse(['message' => $message, 'errors' => ['email' => $message]], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/forgot/password', name: 'api_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent());

        $this->authManager->forgotPassword($data->email);

        return new JsonResponse(['message' => 'Password reset link sent to your email.'], Response::HTTP_OK);
    }

    #[Route('/reset/password', name: 'password_reset_confirm', methods: ['POST'])]
    public function resetPassword(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $success = $this->authManager->resetPassword(
            $data['token'],
            $data['password']
        );

        if (!$success) {
            return $this->json(['error' => 'Token invalide ou expiré'], 400);
        }

        return $this->json(['message' => 'Mot de passe réinitialisé avec succès']);
    }

    #[Route('/verify/{token}', name: 'password_reset_verify', methods: ['GET'])]
    public function verifyToken(string $token): JsonResponse
    {
        $isValid = $this->authManager->isTokenValid($token);

        return $this->json(['valid' => $isValid]);
    }

}
