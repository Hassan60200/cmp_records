<?php

namespace App\User\Application\Command\CreateCustomerByAdmin;

use App\User\Application\Service\CustomerInvitation;
use App\User\Domain\Entity\User;
use App\User\Domain\Exception\EmailAlreadyRegisteredException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;

/**
 * Compte client créé par le studio (POST /admin/users) : mêmes value objects que l'inscription (e-mail normalisé en
 * minuscules, nom, téléphone normalisé), puis unicité de l'e-mail (compte supprimé : adresse déjà libérée par
 * l'anonymisation, donc réutilisable), création sans mot de passe et invitation.
 *
 * Échec de l'e-mail d'invitation : journalisé, le compte est créé quand même (comme l'e-mail de bienvenue et la
 * notification de contact) ; le résultat le signale et l'admin peut renvoyer l'invitation.
 */
final class CreateCustomerByAdminHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CustomerInvitation $invitation,
    ) {}

    /**
     * @throws InvalidUserDataException
     * @throws EmailAlreadyRegisteredException avec l'id du compte existant
     */
    public function __invoke(CreateCustomerByAdminCommand $command): CustomerCreatedByAdmin
    {
        $email = Email::fromString($command->email);
        $name = PersonName::create($command->firstName, $command->lastName);
        $phone = PhoneNumber::fromString($command->cellPhone);

        $existing = $this->users->findByEmail($email);
        if (null !== $existing) {
            throw new EmailAlreadyRegisteredException($existing->getId() ?? throw new \LogicException('A stored user has an id.'));
        }

        $now = new \DateTimeImmutable();
        $user = User::createByAdmin($name, $email, $phone, $now);
        $this->users->save($user);

        $sent = $this->invitation->issue($user, $now);

        return new CustomerCreatedByAdmin(
            $user->getId() ?? throw new \LogicException('The user id is assigned on save.'),
            $sent,
        );
    }
}
