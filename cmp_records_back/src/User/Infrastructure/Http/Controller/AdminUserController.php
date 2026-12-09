<?php

namespace App\User\Infrastructure\Http\Controller;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\CreateCustomerByAdmin\CreateCustomerByAdminCommand;
use App\User\Application\Command\CreateCustomerByAdmin\CreateCustomerByAdminHandler;
use App\User\Application\Command\ResendInvitation\ResendInvitationCommand;
use App\User\Application\Command\ResendInvitation\ResendInvitationHandler;
use App\User\Application\Query\GetUserForAdmin\GetUserForAdminHandler;
use App\User\Application\Query\GetUserForAdmin\GetUserForAdminQuery;
use App\User\Application\Query\ListUsersForAdmin\ListUsersForAdminHandler;
use App\User\Application\Query\ListUsersForAdmin\ListUsersForAdminQuery;
use App\User\Application\ReadModel\AdminUserList\AdminUserView;
use App\User\Infrastructure\Http\RequiredStringFields;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Comptes côté studio (ROLE_ADMIN) : liste, création d'un compte client avec invitation, renvoi de l'invitation.
 * Les exceptions du domaine User sont traduites par UserExceptionSubscriber.
 */
#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    /** Champs acceptés à la création ; "cellPhone" est accepté comme synonyme de "phone" (nom du champ à l'inscription). */
    private const CREATE_FIELDS = ['firstName', 'lastName', 'email', 'phone', 'cellPhone'];
    /** Champs de rôle explicitement refusés : un compte créé par le studio est toujours un compte client. */
    private const ROLE_FIELDS = ['roles', 'role', 'admin', 'isAdmin'];

    // Nom de route conservé tel qu'il était généré par l'ancien AdminController (préfixe "app_admin")
    #[Route('/admin/users', name: 'app_adminapp_admin_user', methods: ['GET'])]
    public function list(ListUsersForAdminHandler $listUsers): JsonResponse
    {
        return new JsonResponse(array_map(self::userJson(...), $listUsers(new ListUsersForAdminQuery())));
    }

    /**
     * Création d'un compte client : {"firstName", "lastName", "email", "phone"} (mêmes règles que l'inscription,
     * téléphone normalisé). Aucun rôle ni mot de passe : ROLE_CUSTOMER, mot de passe défini par le client avec le lien
     * d'invitation envoyé par e-mail. 201 {message, invitationSent} + le compte sous la forme de la liste ; 400 corps
     * invalide, champ inconnu ou de rôle ; 409 {message, existingUserId} si l'adresse est déjà utilisée.
     */
    #[Route('/admin/users', name: 'admin_user_create', methods: ['POST'])]
    public function create(Request $request, CreateCustomerByAdminHandler $createCustomer, GetUserForAdminHandler $getUser): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data) || array_is_list($data) && [] !== $data) {
            return self::badRequest('Corps JSON invalide : un objet est attendu.');
        }
        $roleFields = array_values(array_intersect(array_keys($data), self::ROLE_FIELDS));
        if ([] !== $roleFields) {
            return self::badRequest(sprintf('Champ(s) refusé(s) : %s. Un compte créé par le studio est toujours un compte client : le rôle ne peut pas être choisi.', implode(', ', $roleFields)));
        }
        $unknown = array_values(array_diff(array_keys($data), self::CREATE_FIELDS));
        if ([] !== $unknown) {
            return self::badRequest(sprintf('Champ(s) inconnu(s) : %s. Champs acceptés : firstName, lastName, email, phone.', implode(', ', $unknown)));
        }
        if (\array_key_exists('phone', $data) && \array_key_exists('cellPhone', $data)) {
            return self::badRequest('Indiquez le téléphone dans "phone" seulement.');
        }
        if (\array_key_exists('cellPhone', $data)) {
            $data['phone'] = $data['cellPhone'];
        }
        $error = RequiredStringFields::firstError($data, ['firstName', 'lastName', 'email', 'phone']);
        if (null !== $error) {
            return self::badRequest($error);
        }

        $created = $createCustomer(new CreateCustomerByAdminCommand(
            firstName: $data['firstName'],
            lastName: $data['lastName'],
            email: $data['email'],
            cellPhone: $data['phone'],
        ));
        $user = $getUser(new GetUserForAdminQuery($created->userId));

        return new JsonResponse([
            'message' => $created->invitationSent
                ? 'Compte client créé. Une invitation à définir son mot de passe a été envoyée.'
                : 'Compte client créé, mais l\'e-mail d\'invitation n\'a pas pu être envoyé : renvoyez l\'invitation.',
            'invitationSent' => $created->invitationSent,
        ] + self::userJson($user), Response::HTTP_CREATED);
    }

    /**
     * Renvoi de l'invitation (nouveau lien, l'ancien est invalidé), que la précédente ait expiré ou non.
     * 200 {message} + le compte ; 404 inconnu ou supprimé ; 409 mot de passe déjà défini ; 503 e-mail en échec.
     */
    #[Route('/admin/users/{id}/resend-invitation', name: 'admin_user_resend_invitation', requirements: ['id' => '[1-9]\d{0,9}'], methods: ['POST'])]
    public function resendInvitation(int $id, ResendInvitationHandler $resendInvitation, GetUserForAdminHandler $getUser): JsonResponse
    {
        $userId = UserId::fromInt($id);
        $resendInvitation(new ResendInvitationCommand($userId));

        return new JsonResponse([
            'message' => 'L\'invitation a été renvoyée. Le lien précédent n\'est plus valable.',
        ] + self::userJson($getUser(new GetUserForAdminQuery($userId))));
    }

    /**
     * Champs historiques d'abord (ordre inchangé), puis date d'inscription ("Y-m-d H:i:s" comme les autres listes
     * admin, null si inconnue), nombres de réservations (non annulées / annulées), origine du compte et invitation.
     *
     * @return array<string, mixed>
     */
    private static function userJson(AdminUserView $u): array
    {
        return [
            'id' => $u->id,
            'email' => $u->email,
            'firstName' => $u->firstName,
            'lastName' => $u->lastName,
            'roles' => $u->roles,
            'cellPhone' => $u->cellPhone,
            'createdAt' => $u->createdAt?->format('Y-m-d H:i:s'),
            'bookingsCount' => $u->bookingsCount,
            'cancelledBookingsCount' => $u->cancelledBookingsCount,
            'origin' => $u->origin,
            'invitationPending' => $u->invitationPending,
            'invitationExpiresAt' => $u->invitationExpiresAt?->format('Y-m-d H:i:s'),
            // Échéance passée : l'admin doit renvoyer l'invitation (comparaison dans le fuseau PHP par défaut, celui
            // dans lequel l'échéance est écrite)
            'invitationExpired' => null !== $u->invitationExpiresAt && $u->invitationExpiresAt <= new \DateTimeImmutable(),
        ];
    }

    private static function badRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], Response::HTTP_BAD_REQUEST);
    }
}
