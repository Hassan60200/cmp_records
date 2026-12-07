<?php

namespace App\Booking\Application\Command\CreateStudioClosure;

use App\Booking\Domain\Enum\ClosureReason;

final class CreateStudioClosureCommand
{
    /**
     * @param \DateTimeImmutable $start  début (heure murale du studio) ; si $allDay, premier jour (heure ignorée)
     * @param \DateTimeImmutable $end    fin exclue ; si $allDay, dernier jour **inclus** (heure ignorée)
     * @param \DateTimeImmutable $now    heure courante du studio
     */
    public function __construct(
        public readonly \DateTimeImmutable $start,
        public readonly \DateTimeImmutable $end,
        public readonly bool $allDay,
        public readonly ClosureReason $reason,
        public readonly ?string $comment,
        public readonly \DateTimeImmutable $now,
    ) {}
}
