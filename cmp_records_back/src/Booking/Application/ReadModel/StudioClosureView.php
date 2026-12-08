<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Enum\ClosureReason;
use Symfony\Component\Uid\Uuid;

/**
 * Fermeture exceptionnelle telle qu'affichée. [startAt, endAt[ en heure murale du studio ; pour une fermeture
 * sur journées entières, endAt est le lendemain du dernier jour à 00:00.
 */
final class StudioClosureView
{
    public function __construct(
        public readonly Uuid $id,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly bool $allDay,
        public readonly ClosureReason $reason,
        public readonly ?string $comment,
        public readonly \DateTimeImmutable $createdAt,
    ) {}

    public static function fromEntity(StudioClosure $closure): self
    {
        return new self(
            $closure->getId(),
            $closure->getStartAt(),
            $closure->getEndAt(),
            $closure->isAllDay(),
            $closure->getReason(),
            $closure->getComment(),
            $closure->getCreatedAt(),
        );
    }

    /** Dernier jour inclus d'une fermeture sur journées entières. */
    public function lastDay(): \DateTimeImmutable
    {
        return $this->allDay ? $this->endAt->modify('-1 day') : $this->endAt;
    }
}
