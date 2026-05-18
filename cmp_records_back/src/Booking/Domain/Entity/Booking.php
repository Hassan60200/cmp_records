<?php
namespace App\Booking\Domain\Entity;

use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\InvalidBookingException;
use Symfony\Component\Uid\Uuid;
final class Booking
{
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt = null;

    private function __construct(
        private readonly Uuid $id,
        private readonly Uuid $userId,
        private TimeSlot $slot,
        private ServiceType $service,
    ) {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function create(
        Uuid $userId,
        TimeSlot $slot,
        ServiceType $service,
    ): self {
        if ($slot->isPast()) {
            throw new InvalidBookingException('Cannot book a slot in the past.');
        }

        return new self(Uuid::v4(), $userId, $slot, $service);
    }

    public function getId(): Uuid { return $this->id; }
    public function getUserId(): Uuid { return $this->userId; }
    public function getSlot(): TimeSlot { return $this->slot; }
    public function getService(): ServiceType { return $this->service; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): ?\DateTimeImmutable { return $this->updatedAt; }
}
