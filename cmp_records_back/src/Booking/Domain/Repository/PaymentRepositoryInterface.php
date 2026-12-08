<?php

namespace App\Booking\Domain\Repository;

use App\Booking\Domain\Entity\Payment;
use Symfony\Component\Uid\Uuid;

/**
 * Paiements d'acompte. Jamais supprimés (historique comptable).
 */
interface PaymentRepositoryInterface
{
    public function save(Payment $payment): void;

    public function findById(Uuid $id): ?Payment;

    public function findByBookingId(Uuid $bookingId): ?Payment;

    public function findByCheckoutSessionId(string $sessionId): ?Payment;

    /**
     * Paiements encore PENDING dont l'échéance est antérieure ou égale à $before, les plus anciens d'abord.
     *
     * @return list<Payment>
     */
    public function findPendingExpiredBefore(\DateTimeImmutable $before): array;
}
