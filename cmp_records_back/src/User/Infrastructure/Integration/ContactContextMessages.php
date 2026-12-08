<?php

namespace App\User\Infrastructure\Integration;

use App\Contact\Application\Command\EraseSenderMessages\EraseSenderMessagesCommand;
use App\Contact\Application\Command\EraseSenderMessages\EraseSenderMessagesHandler;
use App\User\Application\Port\ContactMessagesInterface;

/**
 * Adaptateur sortant User → Contact : délègue au cas d'usage du contexte Contact.
 */
final class ContactContextMessages implements ContactMessagesInterface
{
    public function __construct(
        private readonly EraseSenderMessagesHandler $eraseMessages,
    ) {}

    public function eraseMessagesSentFrom(string $email): int
    {
        return ($this->eraseMessages)(new EraseSenderMessagesCommand($email));
    }
}
