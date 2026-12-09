<?php

namespace App\Booking\Application\Command\CreateBookingByAdmin;

use App\Shared\Domain\ValueObject\UserId;

final class CreateBookingByAdminCommand
{
    public function __construct(
        public readonly UserId $customerId,
        /** Slug du service ("recording"…). */
        public readonly string $serviceSlug,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        /** Dérogation explicite aux horaires de la semaine type (jour fermé, heures d'ouverture du jour) seulement. */
        public readonly bool $overrideOpeningHours = false,
    ) {}
}
