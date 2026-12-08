<?php

namespace App\User\Application\Command\ChangePassword;

use App\Shared\Domain\ValueObject\UserId;

final class ChangePasswordCommand
{
    public function __construct(
        /** Utilisateur connecté (JWT). */
        public readonly UserId $userId,
        public readonly string $currentPassword,
        public readonly string $newPassword,
    ) {}
}
