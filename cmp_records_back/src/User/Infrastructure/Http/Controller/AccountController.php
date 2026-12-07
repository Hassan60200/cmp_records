<?php

namespace App\User\Infrastructure\Http\Controller;

use App\Booking\Infrastructure\Http\ServiceCatalog;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\ChangePassword\ChangePasswordCommand;
use App\User\Application\Command\ChangePassword\ChangePasswordHandler;
use App\User\Application\Command\DeleteOwnAccount\DeleteOwnAccountCommand;
use App\User\Application\Command\DeleteOwnAccount\DeleteOwnAccountHandler;
use App\User\Application\Query\ExportPersonalData\ExportPersonalDataHandler;
use App\User\Application\Query\ExportPersonalData\ExportPersonalDataQuery;
use App\User\Application\ReadModel\PersonalData\ExportedBooking;
use App\User\Application\ReadModel\PersonalData\ExportedContactMessage;
use App\User\Application\ReadModel\PersonalData\PersonalDataExport;
use App\User\Infrastructure\Security\JwtCookieFactory;
use App\User\Infrastructure\Security\SecurityUser;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Droits du client sur son propre compte (utilisateur du JWT uniquement, aucun id dans l'URL) :
 * changement de mot de passe, export de ses données, suppression du compte.
 *
 * JWT exigé (access_control ^/api), anti-CSRF par l'en-tête Origin sur PATCH / DELETE (OriginCheckSubscriber),
 * tentatives de mot de passe limitées (RateLimitSubscriber, limiter account_password). Les exceptions du domaine
 * sont traduites par UserExceptionSubscriber.
 */
final class AccountController extends AbstractController
{
    private const STUDIO_TIMEZONE = 'Europe/Paris';
    /** Dates de l'export : heure locale du studio, sans fuseau (comme le reste de l'API). */
    private const DATE_FORMAT = 'Y-m-d\TH:i:s';

    #[Route('/api/me/password', name: 'api_me_password', methods: ['PATCH'])]
    public function changePassword(Request $request, ChangePasswordHandler $changePassword): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_string($data['currentPassword'] ?? null) || !\is_string($data['newPassword'] ?? null)) {
            return new JsonResponse(['message' => 'Le mot de passe actuel et le nouveau mot de passe sont obligatoires.'], Response::HTTP_BAD_REQUEST);
        }

        $changePassword(new ChangePasswordCommand($this->currentUserId(), $data['currentPassword'], $data['newPassword']));

        // Pas de nouveau cookie : le JWT porte l'e-mail et les rôles, pas le mot de passe ; il reste valide
        return new JsonResponse(['message' => 'Votre mot de passe a été modifié.'], Response::HTTP_OK);
    }

    #[Route('/api/me/export', name: 'api_me_export', methods: ['GET'])]
    public function export(ExportPersonalDataHandler $exportPersonalData, ClockInterface $clock): Response
    {
        $export = $exportPersonalData(new ExportPersonalDataQuery($this->currentUserId()));
        if (null === $export) {
            return new JsonResponse(['message' => 'Compte introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $now = $clock->now()->setTimezone(new \DateTimeZone(self::STUDIO_TIMEZONE));
        $response = new JsonResponse($this->exportPayload($export, $now), Response::HTTP_OK);
        $response->setEncodingOptions(\JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
        // Nom de fichier entre guillemets (forme attendue par le front), caractères ASCII sûrs seulement
        $response->headers->set('Content-Disposition', sprintf('attachment; filename="cmp-records-mes-donnees-%s.json"', $now->format('Y-m-d')));
        // Données personnelles : jamais en cache (navigateur, proxy)
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    #[Route('/api/me', name: 'api_me_delete', methods: ['DELETE'])]
    public function delete(Request $request, DeleteOwnAccountHandler $deleteOwnAccount, JwtCookieFactory $jwtCookie): Response
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || !\is_string($data['password'] ?? null) || '' === $data['password']) {
            return new JsonResponse(['message' => 'Le mot de passe est obligatoire pour supprimer le compte.'], Response::HTTP_BAD_REQUEST);
        }

        $deleteOwnAccount(new DeleteOwnAccountCommand($this->currentUserId(), $data['password']));

        // Même cookie expiré que POST /api/logout (mêmes attributs, sinon le navigateur ne l'efface pas)
        $response = new Response(null, Response::HTTP_NO_CONTENT);
        $response->headers->setCookie($jwtCookie->expire());

        return $response;
    }

    private function currentUserId(): UserId
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            // Impossible derrière access_control (JWT exigé sur ^/api) : garde-fou
            throw $this->createAccessDeniedException();
        }

        return UserId::fromInt($user->getId());
    }

    /**
     * @return array<string, mixed>
     */
    private function exportPayload(PersonalDataExport $export, \DateTimeImmutable $now): array
    {
        $date = static fn (?\DateTimeImmutable $d): ?string => $d?->format(self::DATE_FORMAT);
        $profile = $export->profile;

        return [
            'exportedAt' => $now->format(\DATE_ATOM),
            'timezone' => self::STUDIO_TIMEZONE,
            'profile' => [
                'id' => $profile->id,
                'firstName' => $profile->firstName,
                'lastName' => $profile->lastName,
                'email' => $profile->email,
                'cellPhone' => $profile->cellPhone,
                'roles' => $profile->roles,
                'createdAt' => $date($profile->createdAt),
            ],
            'bookings' => array_map(static fn (ExportedBooking $b): array => [
                'id' => $b->number,
                'service' => $b->service,
                'serviceLabel' => ServiceCatalog::SERVICES[$b->service]['name'] ?? $b->service,
                'startAt' => $date($b->startAt),
                'endAt' => $date($b->endAt),
                'totalTime' => $b->totalTime,
                'status' => $b->status,
                'createdAt' => $date($b->createdAt),
                'updatedAt' => $date($b->updatedAt),
                'cancelledAt' => $date($b->cancelledAt),
                'reminderSentAt' => $date($b->reminderSentAt),
            ], $export->bookings),
            'contactMessages' => array_map(static fn (ExportedContactMessage $m): array => [
                'name' => $m->name,
                'email' => $m->email,
                'phone' => $m->phone,
                'subject' => $m->subject,
                'message' => $m->message,
                'sentAt' => $date($m->sentAt),
            ], $export->contactMessages),
        ];
    }
}
