<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\ServiceType;
use Symfony\Component\Uid\Uuid;

/**
 * Réservation telle que lue par les requêtes (ni entité du domaine, ni entité Doctrine).
 */
final class BookingView
{
    public function __construct(
        public readonly Uuid $id,
        public readonly int $number,
        public readonly int $userId,
        public readonly \DateTimeImmutable $startAt,
        public readonly \DateTimeImmutable $endAt,
        public readonly string $totalTime,
        public readonly ServiceType $service,
        public readonly \DateTimeImmutable $createdAt,
        public readonly ?\DateTimeImmutable $updatedAt,
        public readonly BookingStatus $status,
        public readonly ?\DateTimeImmutable $cancelledAt,
        public readonly ?CustomerView $customer = null,
    ) {}
}
