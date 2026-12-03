<?php

namespace App\User\Application\Command\RequestPasswordReset;

use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;

/**
 * Mot de passe oublié. Ne dit jamais si le compte existe : un e-mail inconnu ou invalide est ignoré.
 */
final class RequestPasswordResetHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserNotifierInterface $notifier,
    ) {}

    public function __invoke(RequestPasswordResetCommand $command): void
    {
        try {
            $user = $this->users->findByEmail(Email::fromString($command->email));
        } catch (InvalidUserDataException) {
            return;
        }
        if (null === $user) {
            return;
        }

        // 256 bits aléatoires ; seule l'empreinte est enregistrée, le jeton en clair ne part que dans l'e-mail
        $token = bin2hex(random_bytes(32));
        $user->requestPasswordReset($token, new \DateTimeImmutable());
        $this->users->save($user);

        $this->notifier->passwordResetRequested($user, $token);
    }
}
