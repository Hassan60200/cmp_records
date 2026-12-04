<?php

namespace App\Booking\Domain\Entity;

use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ReminderAlreadySentException;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use Symfony\Component\Uid\Uuid;

/**
 * Réservation d'un créneau du studio.
 *
 * - $id : identité de l'agrégat (UUID v4).
 * - $number : numéro de réservation lisible (« réservation #42 »), attribué par la base à
 *   l'enregistrement. C'est lui que l'API expose sous la clé "id" pour rester compatible avec le front.
 *
 * Pas "final" : Doctrine (PHP < 8.4) génère un proxy par entité, ce qui est impossible sur une classe finale.
 */
class Booking
{
    private ?int $number = null;
    private string $totalTime;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt = null;
    /** Date d'envoi du rappel de la veille ; null tant qu'il n'est pas parti. */
    private ?\DateTimeImmutable $reminderSentAt = null;

    private function __construct(
        private readonly Uuid $id,
        private readonly UserId $userId,
        private TimeSlot $slot,
        private ServiceType $service,
    ) {
        $this->totalTime = $slot->totalTime();
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * @throws InvalidBookingException si le créneau est passé
     */
    public static function create(
        UserId $userId,
        TimeSlot $slot,
        ServiceType $service,
    ): self {
        if ($slot->isPast()) {
            throw new InvalidBookingException('Cannot book a slot in the past.');
        }

        return new self(Uuid::v4(), $userId, $slot, $service);
    }

    public function getId(): Uuid { return $this->id; }
    public function getNumber(): ?int { return $this->number; }
    public function getUserId(): UserId { return $this->userId; }
    public function getSlot(): TimeSlot { return $this->slot; }
    public function getService(): ServiceType { return $this->service; }
    public function getTotalTime(): string { return $this->totalTime; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
    public function getReminderSentAt(): ?\DateTimeImmutable { return $this->reminderSentAt; }

    public function isReminderSent(): bool
    {
        return null !== $this->reminderSentAt;
    }

    /**
     * Enregistre l'envoi du rappel de la veille. Un rappel n'est envoyé qu'une fois par réservation.
     *
     * @throws ReminderAlreadySentException si le rappel a déjà été envoyé
     */
    public function markReminderSent(\DateTimeImmutable $at): void
    {
        if ($this->isReminderSent()) {
            throw new ReminderAlreadySentException();
        }

        $this->reminderSentAt = $at;
    }

    public function belongsTo(UserId $userId): bool
    {
        return $this->userId->equals($userId);
    }
}
