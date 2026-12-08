<?php

namespace App\Tests\Unit\Booking;

use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use Symfony\Component\Uid\Uuid;

final class InMemoryPaymentRepository implements PaymentRepositoryInterface
{
    /** @var array<string, Payment> */
    private array $payments = [];
    /** @var list<Payment> enregistrements successifs (un paiement peut apparaître plusieurs fois) */
    public array $saved = [];

    /**
     * @param list<Payment> $payments
     */
    public function __construct(array $payments = [])
    {
        foreach ($payments as $payment) {
            $this->payments[(string) $payment->getId()] = $payment;
        }
    }

    public function save(Payment $payment): void
    {
        $this->payments[(string) $payment->getId()] = $payment;
        $this->saved[] = $payment;
    }

    public function findById(Uuid $id): ?Payment
    {
        return $this->payments[(string) $id] ?? null;
    }

    public function findByBookingId(Uuid $bookingId): ?Payment
    {
        foreach ($this->payments as $payment) {
            if ($payment->getBookingId()->equals($bookingId)) {
                return $payment;
            }
        }

        return null;
    }

    public function findByCheckoutSessionId(string $sessionId): ?Payment
    {
        foreach ($this->payments as $payment) {
            if ($payment->getCheckoutSessionId() === $sessionId) {
                return $payment;
            }
        }

        return null;
    }

    public function findPendingExpiredBefore(\DateTimeImmutable $before): array
    {
        return array_values(array_filter(
            $this->payments,
            static fn (Payment $p): bool => $p->isPending() && $p->getExpiresAt() <= $before,
        ));
    }
}
