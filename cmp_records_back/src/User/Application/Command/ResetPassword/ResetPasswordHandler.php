<?php

namespace App\User\Application\Command\ResetPassword;

use App\User\Application\Port\PasswordHasherInterface;
use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\ResetTokenHash;

final class ResetPasswordHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
        private readonly UserNotifierInterface $notifier,
    ) {}

    /**
     * @throws InvalidResetTokenException
     * @throws InvalidUserDataException
     */
    public function __invoke(ResetPasswordCommand $command): void
    {
        $user = '' === $command->token ? null : $this->users->findByResetTokenHash(ResetTokenHash::fromPlainToken($command->token));
        if (null === $user) {
            throw new InvalidResetTokenException();
        }
        if ('' === $command->plainPassword) {
            throw new InvalidUserDataException('"password" must not be blank.');
        }

        $user->resetPassword($command->token, $this->hasher->hash($command->plainPassword), new \DateTimeImmutable());
        $this->users->save($user);

        $this->notifier->passwordWasReset($user);
    }
}
