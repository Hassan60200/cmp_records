<?php

namespace App\User\Infrastructure\Http\Controller;

use App\User\Application\Command\RegisterUser\RegisterUserCommand;
use App\User\Application\Command\RegisterUser\RegisterUserHandler;
use App\User\Application\Command\RequestPasswordReset\RequestPasswordResetCommand;
use App\User\Application\Command\RequestPasswordReset\RequestPasswordResetHandler;
use App\User\Application\Command\ResetPassword\ResetPasswordCommand;
use App\User\Application\Command\ResetPassword\ResetPasswordHandler;
use App\User\Application\Query\Authenticate\AuthenticateHandler;
use App\User\Application\Query\Authenticate\AuthenticateQuery;
use App\User\Application\Query\CheckResetToken\CheckResetTokenHandler;
use App\User\Application\Query\CheckResetToken\CheckResetTokenQuery;
use App\User\Infrastructure\Security\JwtCookieFactory;
use App\User\Infrastructure\Security\SecurityUser;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Connexion, inscription et mot de passe oublié. Les exceptions du domaine User sont traduites
 * par UserExceptionSubscriber.
 */
final class AuthController extends AbstractController
{
    #[Route('/api/login', name: 'api_login', methods: ['POST'])]
    public function login(Request $request, AuthenticateHandler $authenticate, JWTTokenManagerInterface $jwtManager, JwtCookieFactory $jwtCookie): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_string($data['email'] ?? null) || !\is_string($data['password'] ?? null)) {
            return new JsonResponse(['message' => 'Email and password are required.'], Response::HTTP_BAD_REQUEST);
        }

        // Même réponse que l'e-mail existe ou non : on ne révèle pas quels comptes existent
        $user = $authenticate(new AuthenticateQuery($data['email'], $data['password']));
        if (null === $user) {
            return new JsonResponse(['message' => 'Identifiants invalides.'], Response::HTTP_UNAUTHORIZED);
        }

        // Le JWT part uniquement dans le cookie HttpOnly BEARER (illisible en JavaScript), jamais dans le corps
        $response = new JsonResponse([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'firstName' => $user->firstName,
                'lastName' => $user->lastName,
                'roles' => $user->roles,
                'cellPhone' => $user->cellPhone,
            ],
        ], Response::HTTP_OK);
        $response->headers->setCookie($jwtCookie->issue($jwtManager->create(SecurityUser::fromView($user))));

        return $response;
    }

    /**
     * Supprime le cookie BEARER. Route publique : la déconnexion doit fonctionner même avec un token expiré ou
     * absent (sur une route PUBLIC_ACCESS, JwtAuthenticator ignore un token périmé au lieu de répondre 401). Le JWT lui-même
     * reste valide jusqu'à son expiration (pas de liste de révocation) : seul le navigateur l'oublie.
     */
    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(JwtCookieFactory $jwtCookie): Response
    {
        $response = new Response(null, Response::HTTP_NO_CONTENT);
        $response->headers->setCookie($jwtCookie->expire());

        return $response;
    }

    #[Route('/api/registration', name: 'api_registration', methods: ['POST'])]
    public function registration(Request $request, RegisterUserHandler $registerUser): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $fields = ['firstName', 'lastName', 'email', 'cellPhone', 'password'];
        if (!\is_array($data)) {
            return new JsonResponse(['message' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }
        foreach ($fields as $field) {
            if (!\is_string($data[$field] ?? null)) {
                return new JsonResponse(['message' => sprintf('"%s" is required and must be a string.', $field)], Response::HTTP_BAD_REQUEST);
            }
        }

        $registerUser(new RegisterUserCommand(
            firstName: $data['firstName'],
            lastName: $data['lastName'],
            email: $data['email'],
            cellPhone: $data['cellPhone'],
            plainPassword: $data['password'],
        ));

        return new JsonResponse(['message' => 'User registered successfully'], Response::HTTP_OK);
    }

    #[Route('/forgot/password', name: 'api_forgot_password', methods: ['POST'])]
    public function forgotPassword(Request $request, RequestPasswordResetHandler $requestPasswordReset): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (\is_array($data) && \is_string($data['email'] ?? null)) {
            $requestPasswordReset(new RequestPasswordResetCommand($data['email']));
        }

        // Toujours la même réponse : on ne révèle pas quels comptes existent
        return new JsonResponse(['message' => 'Password reset link sent to your email.'], Response::HTTP_OK);
    }

    #[Route('/reset/password', name: 'password_reset_confirm', methods: ['POST'])]
    public function resetPassword(Request $request, ResetPasswordHandler $resetPassword): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_string($data['token'] ?? null) || !\is_string($data['password'] ?? null)) {
            return new JsonResponse(['error' => 'Token invalide ou expiré'], Response::HTTP_BAD_REQUEST);
        }

        $resetPassword(new ResetPasswordCommand($data['token'], $data['password']));

        return new JsonResponse(['message' => 'Mot de passe réinitialisé avec succès']);
    }

    #[Route('/verify/{token}', name: 'password_reset_verify', methods: ['GET'])]
    public function verifyToken(string $token, CheckResetTokenHandler $checkResetToken): JsonResponse
    {
        return new JsonResponse(['valid' => $checkResetToken(new CheckResetTokenQuery($token))]);
    }
}
