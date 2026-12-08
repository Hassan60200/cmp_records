<?php

namespace App\Contact\Application\Command\ChangeContactMessageReadStatus;

final class ChangeContactMessageReadStatusCommand
{
    public function __construct(
        public readonly string $messageId,
        public readonly bool $read,
    ) {}
}
