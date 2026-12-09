<?php

namespace App\User\Application\Command\ResendInvitation;

use App\User\Application\Exception\InvitationNotSentException;
use App\User\Application\Service\CustomerInvitation;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\InvitationNotPendingException;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Repository\UserRepositoryInterface;

/**
 * Renvoi de l'invitation (POST /admin/users/{id}/resend-invitation) : nouveau jeton et nouvelle échéance, l'ancien
 * lien est invalidé. Possible que l'invitation précédente ait expiré ou non (un client qui a perdu l'e-mail n'a pas à
 * attendre l'expiration) ; refusé si le mot de passe est déjà défini.
 */
final class ResendInvitationHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CustomerInvitation $invitation,
    ) {}

    /**
     * @throws UserNotFoundException
     * @throws AccountDeletedException     compte supprimé (404)
     * @throws InvitationNotPendingException mot de passe déjà défini (409)
     * @throws InvitationNotSentException  e-mail en échec (503)
     */
    public function __invoke(ResendInvitationCommand $command): void
    {
        $user = $this->users->findById($command->userId) ?? throw new UserNotFoundException();

        if (!$this->invitation->issue($user, new \DateTimeImmutable())) {
            throw new InvitationNotSentException();
        }
    }
}
