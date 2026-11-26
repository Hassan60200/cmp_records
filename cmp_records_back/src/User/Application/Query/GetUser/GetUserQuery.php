<?php

namespace App\User\Application\Query\GetUser;

use App\Shared\Domain\ValueObject\UserId;

final class GetUserQuery
{
    public function __construct(
        public readonly UserId $userId,
    ) {}
}
