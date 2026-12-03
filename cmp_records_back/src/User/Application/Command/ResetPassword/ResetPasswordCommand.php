<?php

namespace App\User\Application\Command\ResetPassword;

final class ResetPasswordCommand
{
    public function __construct(
        public readonly string $token,
        public readonly string $plainPassword,
    ) {}
}
