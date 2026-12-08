<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\BookingNotAwaitingPaymentException;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;

/**
 * Statut de la réservation selon l'acompte : PENDING → CONFIRMED (payé) ou CANCELLED (délai dépassé).
 */
final class BookingDepositTest extends TestCase
{
    public function testPricedServiceWithDepositPolicyIsPending(): void
    {
        $booking = self::book(5000, new DepositPolicy());

        $this->assertSame(BookingStatus::PENDING, $booking->getStatus());
        $this->assertTrue($booking->isAwaitingPayment());
        $this->assertTrue($booking->getStatus()->holdsSlot(), 'une réservation en attente bloque le créneau');
    }

    public function testUnpricedServiceIsConfirmedEvenWithDepositPolicy(): void
    {
        $this->assertSame(BookingStatus::CONFIRMED, self::book(null, new DepositPolicy())->getStatus());
    }

    public function testFreeServiceIsConfirmed(): void
    {
        $this->assertSame(BookingStatus::CONFIRMED, self::book(0, new DepositPolicy())->getStatus());
    }

    public function testWithoutDepositPolicyEveryBookingIsConfirmed(): void
    {
        $this->assertSame(BookingStatus::CONFIRMED, self::book(5000, null)->getStatus());
    }

    public function testPaymentConfirmsThePendingBooking(): void
    {
        $booking = self::book(5000, new DepositPolicy());

        $booking->confirmPayment(new \DateTimeImmutable('2030-01-01 10:10'));

        $this->assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
        $this->assertNull($booking->getCancelledAt());
        $this->assertEquals(new \DateTimeImmutable('2030-01-01 10:10'), $booking->getUpdatedAt());
    }

    public function testExpirationCancelsThePendingBookingAndFreesTheSlot(): void
    {
        $booking = self::book(5000, new DepositPolicy());

        $booking->expireUnpaid(new \DateTimeImmutable('2030-01-01 10:30'));

        $this->assertSame(BookingStatus::CANCELLED, $booking->getStatus());
        $this->assertFalse($booking->getStatus()->holdsSlot());
        $this->assertEquals(new \DateTimeImmutable('2030-01-01 10:30'), $booking->getCancelledAt());
    }

    public function testConfirmedBookingCannotBeConfirmedByAPaymentAgain(): void
    {
        $booking = self::book(5000, new DepositPolicy());
        $booking->confirmPayment(new \DateTimeImmutable('2030-01-01 10:10'));

        $this->expectException(BookingNotAwaitingPaymentException::class);
        $booking->confirmPayment(new \DateTimeImmutable('2030-01-01 10:11'));
    }

    public function testCancelledBookingCannotBeConfirmedByALatePayment(): void
    {
        $booking = self::book(5000, new DepositPolicy());
        $booking->expireUnpaid(new \DateTimeImmutable('2030-01-01 10:30'));

        $this->expectException(BookingNotAwaitingPaymentException::class);
        $booking->confirmPayment(new \DateTimeImmutable('2030-01-01 10:31'));
    }

    public function testConfirmedBookingDoesNotExpire(): void
    {
        $this->expectException(BookingNotAwaitingPaymentException::class);

        self::book(null, new DepositPolicy())->expireUnpaid(new \DateTimeImmutable('2030-01-01 10:30'));
    }

    public function testPendingBookingCanBeCancelledByTheStudio(): void
    {
        $booking = self::book(5000, new DepositPolicy());

        $booking->cancelByAdmin(new \DateTimeImmutable('2030-01-01 10:10'));

        $this->assertTrue($booking->isCancelled());
    }

    private static function book(?int $hourlyPriceCents, ?DepositPolicy $policy): Booking
    {
        $start = new \DateTimeImmutable('+10 days 10:00');

        return Booking::create(
            UserId::fromInt(1),
            TimeSlot::create($start, $start->modify('+1 hour')),
            ServiceFixture::service(hourlyPriceCents: $hourlyPriceCents),
            $policy,
        );
    }
}
