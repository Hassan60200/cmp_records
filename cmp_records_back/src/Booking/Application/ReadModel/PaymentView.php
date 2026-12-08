<?php

namespace App\Booking\Application\ReadModel;

use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\PaymentStatus;
use Symfony\Component\Uid\Uuid;

/**
 * Paiement d'acompte tel que listé dans l'administration (avec sa réservation et son client).
 */
final class PaymentView
{
    public function __construct(
        public readonly Uuid $id,
        public readonly PaymentStatus $status,
        public readonly int $amountCents,
        public readonly \DateTimeImmutable $createdAt,
        public readonly \DateTimeImmutable $expiresAt,
        public readonly ?\DateTimeImmutable $paidAt,
        public readonly ?\DateTimeImmutable $refundedAt,
        public readonly ?\DateTimeImmutable $expiredAt,
        public readonly int $bookingNumber,
        public readonly BookingStatus $bookingStatus,
        public readonly \DateTimeImmutable $bookingStartAt,
        public readonly \DateTimeImmutable $bookingEndAt,
        public readonly ?int $bookingPriceCents,
        public readonly string $serviceSlug,
        public readonly string $serviceName,
        public readonly CustomerView $customer,
    ) {}
}
