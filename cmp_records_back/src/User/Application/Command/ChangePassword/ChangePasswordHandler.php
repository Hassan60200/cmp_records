<?php

namespace App\User\Application\Command\ChangePassword;

use App\Shared\Application\Port\DomainEventPublisherInterface;
use App\User\Application\Policy\PasswordPolicy;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\InvalidCurrentPasswordException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\PasswordUnchangedException;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Repository\UserRepositoryInterface;

/**
 * Changement de mot de passe par le client connecté (PATCH /api/me/password).
 *
 * Le mot de passe actuel est exigé (un JWT volé ou une session laissée ouverte ne suffit pas), le nouveau suit
 * les règles de l'inscription (PasswordPolicy) et doit différer de l'actuel. Une demande de réinitialisation
 * en cours est annulée. Les JWT déjà émis restent valides jusqu'à leur expiration (pas de liste de révocation).
 */
final class ChangePasswordHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
        private readonly UserNotifierInterface $notifier,
        private readonly DomainEventPublisherInterface $events,
    ) {}

    /**
     * @throws UserNotFoundException
     * @throws AccountDeletedException
     * @throws InvalidCurrentPasswordException si le mot de passe actuel est incorrect
     * @throws InvalidUserDataException si le nouveau mot de passe ne respecte pas les règles
     * @throws PasswordUnchangedException si le nouveau mot de passe est identique à l'actuel
     */
    public function __invoke(ChangePasswordCommand $command): void
    {
        $user = $this->users->findById($command->userId) ?? throw new UserNotFoundException();
        if ($user->isDeleted()) {
            throw new AccountDeletedException();
        }
        // Sans mot de passe défini (invitation en attente, connexion de toute façon impossible) : aucun mot de passe
        // actuel ne peut être vérifié
        $currentHash = $user->getPasswordHash();
        if (null === $currentHash || !$this->hasher->verify($currentHash, $command->currentPassword)) {
            throw new InvalidCurrentPasswordException();
        }

        PasswordPolicy::assertAcceptable($command->newPassword, 'newPassword');
        if ($this->hasher->verify($currentHash, $command->newPassword)) {
            throw new PasswordUnchangedException();
        }

        $user->changePassword($this->hasher->hash($command->newPassword), new \DateTimeImmutable());
        $this->users->save($user);
        $this->events->publish(...$user->releaseEvents());

        $this->notifier->passwordChanged($user);
    }
}
