<?php

namespace App\User\Application\Command\RegisterUser;

final class RegisterUserCommand
{
    public function __construct(
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $cellPhone,
        public readonly string $plainPassword,
    ) {}
}
