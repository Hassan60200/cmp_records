<?php

namespace App\User\Application\Command\RegisterUser;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Exception\EmailAlreadyUsedException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;

final class RegisterUserHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
        private readonly UserNotifierInterface $notifier,
    ) {}

    /**
     * @throws InvalidUserDataException
     * @throws EmailAlreadyUsedException
     */
    public function __invoke(RegisterUserCommand $command): UserId
    {
        if ('' === $command->plainPassword) {
            throw new InvalidUserDataException('"password" must not be blank.');
        }

        $email = Email::fromString($command->email);
        if (null !== $this->users->findByEmail($email)) {
            throw new EmailAlreadyUsedException();
        }

        $user = User::register(
            PersonName::create($command->firstName, $command->lastName),
            $email,
            PhoneNumber::fromString($command->cellPhone),
            $this->hasher->hash($command->plainPassword),
        );

        $this->users->save($user);

        // Après l'enregistrement : le compte existe même si l'e-mail de bienvenue ne part pas
        $this->notifier->userRegistered($user);

        return $user->getId() ?? throw new \LogicException('The user id is assigned on save.');
    }
}
