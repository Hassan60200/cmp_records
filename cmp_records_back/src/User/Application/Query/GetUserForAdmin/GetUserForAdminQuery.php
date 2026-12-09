<?php

namespace App\User\Application\Query\GetUserForAdmin;

use App\Shared\Domain\ValueObject\UserId;

final class GetUserForAdminQuery
{
    public function __construct(
        public readonly UserId $userId,
    ) {}
}
