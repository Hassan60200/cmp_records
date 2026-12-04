<?php

namespace App\Contact\Application\Command\ChangeContactMessageReadStatus;

use App\Contact\Application\ReadModel\ContactMessageView;
use App\Contact\Domain\Exception\ContactMessageNotFoundException;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Marque un message comme lu ou non lu (administration).
 */
final class ChangeContactMessageReadStatusHandler
{
    public function __construct(
        private readonly ContactMessageRepositoryInterface $messages,
    ) {}

    /**
     * @throws ContactMessageNotFoundException si l'id est inconnu ou n'est pas un UUID
     */
    public function __invoke(ChangeContactMessageReadStatusCommand $command): ContactMessageView
    {
        if (!Uuid::isValid($command->messageId)) {
            throw new ContactMessageNotFoundException();
        }

        $message = $this->messages->findById(Uuid::fromString($command->messageId))
            ?? throw new ContactMessageNotFoundException();

        if ($command->read) {
            $message->markAsRead();
        } else {
            $message->markAsUnread();
        }
        $this->messages->save($message);

        return ContactMessageView::fromMessage($message);
    }
}
