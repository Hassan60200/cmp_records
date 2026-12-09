<?php

namespace App\User\Application\Command\ResendInvitation;

use App\Shared\Domain\ValueObject\UserId;

final class ResendInvitationCommand
{
    public function __construct(
        public readonly UserId $userId,
    ) {}
}
