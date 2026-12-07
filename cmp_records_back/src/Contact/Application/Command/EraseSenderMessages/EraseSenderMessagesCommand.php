<?php

namespace App\Contact\Application\Command\EraseSenderMessages;

final class EraseSenderMessagesCommand
{
    public function __construct(
        public readonly string $senderEmail,
    ) {}
}
