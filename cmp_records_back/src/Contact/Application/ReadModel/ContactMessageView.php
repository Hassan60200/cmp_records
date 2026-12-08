<?php

namespace App\Contact\Application\ReadModel;

use App\Contact\Domain\Entity\ContactMessage;

/**
 * Message de contact tel que renvoyé aux contrôleurs (jamais l'entité elle-même).
 */
final class ContactMessageView
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $email,
        public readonly ?string $phone,
        public readonly string $subject,
        public readonly string $message,
        public readonly bool $read,
        public readonly \DateTimeImmutable $createdAt,
    ) {}

    public static function fromMessage(ContactMessage $message): self
    {
        return new self(
            id: $message->getId()->toRfc4122(),
            name: $message->getName(),
            email: $message->getEmail(),
            phone: $message->getPhone(),
            subject: $message->getSubject(),
            message: $message->getMessage(),
            read: $message->isRead(),
            createdAt: $message->getCreatedAt(),
        );
    }
}
