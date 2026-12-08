<?php

namespace App\User\Application\Command\DeleteOwnAccount;

use App\Shared\Domain\ValueObject\UserId;

final class DeleteOwnAccountCommand
{
    public function __construct(
        /** Utilisateur connecté (JWT). */
        public readonly UserId $userId,
        /** Mot de passe actuel, exigé pour confirmer la suppression. */
        public readonly string $password,
    ) {}
}
