<?php

namespace App\Contact\Infrastructure\Http\Controller;

use App\Contact\Application\Command\SendContactMessage\SendContactMessageCommand;
use App\Contact\Application\Command\SendContactMessage\SendContactMessageHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Formulaire de contact du site (public, limité par IP : RateLimitSubscriber, route "api_contact").
 * Corps attendu (celui du front) : {"name", "email", "phone" (facultatif), "subject", "message"}.
 * Les règles métier (vide, longueur, e-mail) sont vérifiées par le domaine, traduites en 400 par ContactExceptionSubscriber.
 */
final class ContactController extends AbstractController
{
    private const REQUIRED_FIELDS = ['name', 'email', 'subject', 'message'];

    #[Route('/api/contact', name: 'api_contact', methods: ['POST'])]
    public function __invoke(Request $request, SendContactMessageHandler $sendContactMessage): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return self::badRequest('Corps de requête JSON invalide.');
        }
        foreach (self::REQUIRED_FIELDS as $field) {
            if (!\is_string($data[$field] ?? null)) {
                return self::badRequest(sprintf('Le champ "%s" est obligatoire et doit être une chaîne.', $field));
            }
        }
        $phone = $data['phone'] ?? null;
        if (null !== $phone && !\is_string($phone)) {
            return self::badRequest('Le champ "phone" doit être une chaîne.');
        }

        $sendContactMessage(new SendContactMessageCommand(
            name: $data['name'],
            email: $data['email'],
            phone: $phone,
            subject: $data['subject'],
            message: $data['message'],
        ));

        return new JsonResponse(['message' => 'Votre message a bien été envoyé.'], Response::HTTP_CREATED);
    }

    /**
     * 400 avec le message sous "message" (comme les autres routes) et sous "error" (clé lue par la page contact du front).
     */
    public static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message, 'error' => $message], Response::HTTP_BAD_REQUEST);
    }
}
