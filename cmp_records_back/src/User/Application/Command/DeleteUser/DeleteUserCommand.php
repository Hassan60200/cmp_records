<?php

namespace App\User\Application\Command\DeleteUser;

use App\Shared\Domain\ValueObject\UserId;

final class DeleteUserCommand
{
    public function __construct(
        public readonly UserId $userId,
    ) {}
}
