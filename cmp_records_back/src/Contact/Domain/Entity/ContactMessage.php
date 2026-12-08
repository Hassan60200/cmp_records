<?php

namespace App\Contact\Domain\Entity;

use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\SenderPhone;
use App\Contact\Domain\ValueObject\Subject;
use Symfony\Component\Uid\Uuid;

/**
 * Message envoyé par le formulaire de contact du site (expéditeur avec ou sans compte).
 * Les champs sont validés par leurs value objects ; un message reçu est « non lu » jusqu'à ce que
 * l'admin le marque comme lu.
 *
 * Pas "final" : Doctrine (PHP < 8.4) génère un proxy par entité.
 */
class ContactMessage
{
    private string $name;
    private string $email;
    private ?string $phone;
    private string $subject;
    private string $message;
    private bool $read = false;

    private function __construct(
        private readonly Uuid $id,
        SenderName $name,
        SenderEmail $email,
        ?SenderPhone $phone,
        Subject $subject,
        MessageBody $message,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        $this->name = $name->toString();
        $this->email = $email->toString();
        $this->phone = $phone?->toString();
        $this->subject = $subject->toString();
        $this->message = $message->toString();
    }

    /**
     * Réception d'un message : il est non lu.
     */
    public static function receive(
        SenderName $name,
        SenderEmail $email,
        ?SenderPhone $phone,
        Subject $subject,
        MessageBody $message,
        ?\DateTimeImmutable $receivedAt = null,
    ): self {
        return new self(Uuid::v4(), $name, $email, $phone, $subject, $message, $receivedAt ?? new \DateTimeImmutable());
    }

    public function markAsRead(): void
    {
        $this->read = true;
    }

    public function markAsUnread(): void
    {
        $this->read = false;
    }

    public function getId(): Uuid { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getEmail(): string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getSubject(): string { return $this->subject; }
    public function getMessage(): string { return $this->message; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function isRead(): bool { return $this->read; }
}
