<?php

namespace App\User\Application\Command\UpdateProfile;

use App\Shared\Domain\ValueObject\UserId;

/**
 * Champs à null : inchangés.
 */
final class UpdateProfileCommand
{
    public function __construct(
        public readonly UserId $userId,
        public readonly ?string $firstName = null,
        public readonly ?string $lastName = null,
        public readonly ?string $email = null,
        public readonly ?string $cellPhone = null,
    ) {}
}
