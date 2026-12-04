<?php

namespace App\Contact\Infrastructure\Http\Controller;

use App\Contact\Application\Command\ChangeContactMessageReadStatus\ChangeContactMessageReadStatusCommand;
use App\Contact\Application\Command\ChangeContactMessageReadStatus\ChangeContactMessageReadStatusHandler;
use App\Contact\Application\Query\ListContactMessages\ListContactMessagesHandler;
use App\Contact\Application\Query\ListContactMessages\ListContactMessagesQuery;
use App\Contact\Application\ReadModel\ContactMessageView;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Messages de contact côté administration. Id inconnu (ou qui n'est pas un UUID) → 404 via ContactExceptionSubscriber.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminContactMessageController extends AbstractController
{
    #[Route('/admin/messages', name: 'admin_contact_messages', methods: ['GET'])]
    public function list(ListContactMessagesHandler $listMessages): JsonResponse
    {
        return new JsonResponse(array_map(self::toArray(...), $listMessages(new ListContactMessagesQuery())));
    }

    /**
     * Corps attendu : {"read": true|false}.
     */
    #[Route('/admin/messages/{id}', name: 'admin_contact_message_update', methods: ['PATCH'])]
    public function update(string $id, Request $request, ChangeContactMessageReadStatusHandler $changeReadStatus): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_bool($data['read'] ?? null)) {
            return new JsonResponse(['message' => 'Le champ "read" est obligatoire et doit être un booléen.'], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse(self::toArray($changeReadStatus(new ChangeContactMessageReadStatusCommand($id, $data['read']))));
    }

    /**
     * @return array<string, mixed>
     */
    private static function toArray(ContactMessageView $m): array
    {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'email' => $m->email,
            'phone' => $m->phone,
            'subject' => $m->subject,
            'message' => $m->message,
            'read' => $m->read,
            'createdAt' => $m->createdAt->format('Y-m-d H:i:s'),
        ];
    }
}
