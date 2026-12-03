<?php

namespace App\User\Application\ReadModel;

use App\User\Domain\Entity\User;

/**
 * Utilisateur tel que renvoyé par les requêtes (sans mot de passe ni jeton de réinitialisation).
 */
final class UserView
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $cellPhone,
        public readonly array $roles,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(
            id: (int) $user->getId()?->toInt(),
            email: $user->getEmail(),
            firstName: $user->getFirstName(),
            lastName: $user->getLastName(),
            cellPhone: $user->getCellPhone(),
            roles: $user->getRoles(),
        );
    }
}
