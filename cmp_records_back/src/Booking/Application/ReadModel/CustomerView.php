<?php

namespace App\Booking\Application\ReadModel;

final class CustomerView
{
    public function __construct(
        public readonly int $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
    ) {}
}
