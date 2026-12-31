<?php

namespace App\User\Application\Service;

use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\InvitationNotPendingException;
use App\User\Domain\Policy\InvitationPolicy;
use App\User\Domain\Repository\UserRepositoryInterface;

/**
 * Émission d'une invitation (création par le studio et renvoi) : même mécanisme que le mot de passe oublié
 * (jeton aléatoire de 256 bits, seule l'empreinte SHA-256 en base, `users.reset_token_hash`), échéance donnée par
 * InvitationPolicy (USER_INVITATION_TTL_DAYS) au lieu d'une heure. Le jeton en clair ne part que dans l'e-mail.
 */
final class CustomerInvitation
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserNotifierInterface $notifier,
        private readonly InvitationPolicy $policy,
    ) {}

    /**
     * Enregistre le nouveau jeton (l'ancien est invalidé) puis envoie l'e-mail.
     *
     * @return bool true si l'e-mail est parti
     *
     * @throws AccountDeletedException
     * @throws InvitationNotPendingException si le mot de passe est déjà défini
     */
    public function issue(User $user, \DateTimeImmutable $now): bool
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = $this->policy->expiresAt($now);

        $user->invite($token, $expiresAt, $now);
        $this->users->save($user);

        return $this->notifier->customerInvited($user, $token, $expiresAt);
    }
}
