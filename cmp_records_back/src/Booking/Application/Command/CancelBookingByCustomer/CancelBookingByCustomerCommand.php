<?php

namespace App\Booking\Application\Command\CancelBookingByCustomer;

use App\Shared\Domain\ValueObject\UserId;
use Symfony\Component\Uid\Uuid;

final class CancelBookingByCustomerCommand
{
    public function __construct(
        public readonly Uuid $bookingId,
        /** Client qui demande l'annulation (utilisateur du JWT). */
        public readonly UserId $customerId,
        public readonly \DateTimeImmutable $now,
    ) {}
}
