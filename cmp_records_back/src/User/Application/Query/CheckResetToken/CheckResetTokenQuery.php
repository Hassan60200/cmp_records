<?php

namespace App\User\Application\Query\CheckResetToken;

final class CheckResetTokenQuery
{
    public function __construct(
        public readonly string $token,
    ) {}
}
