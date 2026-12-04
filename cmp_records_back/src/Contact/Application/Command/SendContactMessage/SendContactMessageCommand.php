<?php

namespace App\Contact\Application\Command\SendContactMessage;

final class SendContactMessageCommand
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $subject,
        public readonly string $message,
    ) {}
}
