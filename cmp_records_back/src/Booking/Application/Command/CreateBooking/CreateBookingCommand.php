<?php

namespace App\Booking\Application\Command\CreateBooking;

use App\Shared\Domain\ValueObject\UserId;

final class CreateBookingCommand
{
    public function __construct(
        public readonly UserId $userId,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        /** Slug du service ("recording"…). */
        public readonly string $serviceSlug,
        /** Heure courante du studio (départ du délai de paiement de l'acompte) ; null : maintenant. */
        public readonly ?\DateTimeImmutable $now = null,
    ) {}
}
