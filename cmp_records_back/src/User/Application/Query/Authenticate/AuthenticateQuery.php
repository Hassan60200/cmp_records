<?php

namespace App\User\Application\Query\Authenticate;

final class AuthenticateQuery
{
    public function __construct(
        public readonly string $email,
        public readonly string $plainPassword,
    ) {}
}
