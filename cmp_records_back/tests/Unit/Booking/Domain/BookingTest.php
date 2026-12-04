<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ReminderAlreadySentException;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    public function testCreateAFutureBooking(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:30'));

        $booking = Booking::create(UserId::fromInt(7), $slot, ServiceType::MIXING);

        $this->assertInstanceOf(\Symfony\Component\Uid\UuidV4::class, $booking->getId());
        $this->assertNull($booking->getNumber(), 'numéro attribué à l\'enregistrement');
        $this->assertTrue($booking->belongsTo(UserId::fromInt(7)));
        $this->assertFalse($booking->belongsTo(UserId::fromInt(8)));
        $this->assertSame(ServiceType::MIXING, $booking->getService());
        $this->assertSame('01:30:00', $booking->getTotalTime());
        $this->assertNull($booking->getUpdatedAt());
    }

    public function testCannotBookASlotInThePast(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('-2 days 10:00'), new \DateTimeImmutable('-2 days 11:00'));

        $this->expectException(InvalidBookingException::class);

        Booking::create(UserId::fromInt(1), $slot, ServiceType::RECORDING);
    }

    public function testEachBookingHasItsOwnIdentity(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        $a = Booking::create(UserId::fromInt(1), $slot, ServiceType::RECORDING);
        $b = Booking::create(UserId::fromInt(1), $slot, ServiceType::RECORDING);

        $this->assertFalse($a->getId()->equals($b->getId()));
    }

    public function testUserIdMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        UserId::fromInt(0);
    }

    public function testANewBookingHasNoReminderSent(): void
    {
        $booking = self::tomorrowBooking();

        $this->assertFalse($booking->isReminderSent());
        $this->assertNull($booking->getReminderSentAt());
    }

    public function testMarkReminderSentRecordsTheDate(): void
    {
        $booking = self::tomorrowBooking();
        $at = new \DateTimeImmutable('2030-01-01 18:00:00');

        $booking->markReminderSent($at);

        $this->assertTrue($booking->isReminderSent());
        $this->assertSame($at, $booking->getReminderSentAt());
    }

    public function testAReminderCannotBeMarkedSentTwice(): void
    {
        $booking = self::tomorrowBooking();
        $booking->markReminderSent(new \DateTimeImmutable('2030-01-01 18:00:00'));

        $this->expectException(ReminderAlreadySentException::class);

        $booking->markReminderSent(new \DateTimeImmutable('2030-01-01 18:05:00'));
    }

    private static function tomorrowBooking(): Booking
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        return Booking::create(UserId::fromInt(1), $slot, ServiceType::RECORDING);
    }
}
