<?php

namespace App\User\Application\ReadModel\PersonalData;

final class ExportedContactMessage
{
    public function __construct(
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $subject,
        public readonly string $message,
        public readonly \DateTimeImmutable $sentAt,
    ) {}
}
