<?php

namespace App\User\Application\Command\RequestPasswordReset;

final class RequestPasswordResetCommand
{
    public function __construct(
        public readonly string $email,
    ) {}
}
