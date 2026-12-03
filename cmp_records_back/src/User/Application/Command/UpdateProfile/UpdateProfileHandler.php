<?php

namespace App\User\Application\Command\UpdateProfile;

use App\User\Domain\Exception\EmailAlreadyUsedException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PhoneNumber;

/**
 * Le contrôle « qui a le droit de modifier ce profil » est fait par l'Infrastructure (contrôleur).
 */
final class UpdateProfileHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @throws UserNotFoundException
     * @throws InvalidUserDataException
     * @throws EmailAlreadyUsedException
     */
    public function __invoke(UpdateProfileCommand $command): void
    {
        $user = $this->users->findById($command->userId) ?? throw new UserNotFoundException();

        $email = null === $command->email ? null : Email::fromString($command->email);
        if (null !== $email) {
            $owner = $this->users->findByEmail($email);
            if (null !== $owner && $owner !== $user) {
                throw new EmailAlreadyUsedException();
            }
        }

        $user->changeProfile(
            firstName: $command->firstName,
            lastName: $command->lastName,
            email: $email,
            cellPhone: null === $command->cellPhone ? null : PhoneNumber::fromString($command->cellPhone),
        );

        $this->users->save($user);
    }
}
