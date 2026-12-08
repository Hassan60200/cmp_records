<?php

namespace App\Contact\Application\Command\SendContactMessage;

use App\Contact\Application\Port\ContactNotifierInterface;
use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\Exception\InvalidContactMessageException;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\SenderPhone;
use App\Contact\Domain\ValueObject\Subject;
use Symfony\Component\Uid\Uuid;

final class SendContactMessageHandler
{
    public function __construct(
        private readonly ContactMessageRepositoryInterface $messages,
        private readonly ContactNotifierInterface $notifier,
    ) {}

    /**
     * @throws InvalidContactMessageException
     */
    public function __invoke(SendContactMessageCommand $command): Uuid
    {
        $message = ContactMessage::receive(
            SenderName::fromString($command->name),
            SenderEmail::fromString($command->email),
            SenderPhone::fromNullable($command->phone),
            Subject::fromString($command->subject),
            MessageBody::fromString($command->message),
        );

        $this->messages->save($message);

        // Après l'enregistrement : le message est conservé même si l'e-mail au studio ne part pas
        $this->notifier->contactMessageReceived($message);

        return $message->getId();
    }
}
