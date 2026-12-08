<?php

namespace App\Contact\Application\Command\EraseSenderMessages;

use App\Contact\Domain\Exception\InvalidContactMessageException;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use App\Contact\Domain\ValueObject\SenderEmail;

/**
 * Efface tous les messages de contact envoyés depuis une adresse (suppression du compte de son titulaire).
 *
 * Suppression physique plutôt qu'anonymisation : un message n'a pas d'usage statistique (seul le nombre de
 * non lus, toujours « actuel », est affiché à l'admin), et son sujet et son texte libre peuvent contenir des
 * données personnelles qu'aucune anonymisation automatique ne garantit d'effacer.
 *
 * @return int nombre de messages supprimés
 */
final class EraseSenderMessagesHandler
{
    public function __construct(
        private readonly ContactMessageRepositoryInterface $messages,
    ) {}

    public function __invoke(EraseSenderMessagesCommand $command): int
    {
        try {
            $email = SenderEmail::fromString($command->senderEmail);
        } catch (InvalidContactMessageException) {
            // Adresse que le formulaire n'accepte pas (plus longue que 180 caractères…) : aucun message possible
            return 0;
        }

        $messages = $this->messages->findBySenderEmail($email);
        foreach ($messages as $message) {
            $this->messages->remove($message);
        }

        return \count($messages);
    }
}
