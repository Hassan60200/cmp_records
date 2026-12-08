<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ReminderAlreadySentException;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\ValueObject\Money;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    public function testCreateAFutureBooking(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:30'));

        $service = ServiceFixture::service('mixing', 'Mixage & Mastering');
        $booking = Booking::create(UserId::fromInt(7), $slot, $service);

        $this->assertInstanceOf(\Symfony\Component\Uid\UuidV4::class, $booking->getId());
        $this->assertNull($booking->getNumber(), 'numéro attribué à l\'enregistrement');
        $this->assertTrue($booking->belongsTo(UserId::fromInt(7)));
        $this->assertFalse($booking->belongsTo(UserId::fromInt(8)));
        $this->assertTrue($service->getId()->equals($booking->getServiceId()));
        $this->assertSame('01:30:00', $booking->getTotalTime());
        $this->assertNull($booking->getUpdatedAt());
    }

    public function testCannotBookASlotInThePast(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('-2 days 10:00'), new \DateTimeImmutable('-2 days 11:00'));

        $this->expectException(InvalidBookingException::class);

        Booking::create(UserId::fromInt(1), $slot, ServiceFixture::service());
    }

    public function testEachBookingHasItsOwnIdentity(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        $a = Booking::create(UserId::fromInt(1), $slot, ServiceFixture::service());
        $b = Booking::create(UserId::fromInt(1), $slot, ServiceFixture::service());

        $this->assertFalse($a->getId()->equals($b->getId()));
    }

    public function testPriceIsFrozenAtBookingTime(): void
    {
        $service = ServiceFixture::service(hourlyPriceCents: 4000);
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:30'));

        $booking = Booking::create(UserId::fromInt(1), $slot, $service);
        // Le prix du service change ensuite : la réservation garde le sien
        $service->changeHourlyPrice(Money::fromCents(9900));
        $service->changeHourlyPrice(null);

        $this->assertSame(6000, $booking->getPrice()?->cents(), '90 min à 40 €/h');
        $this->assertSame(4000, $booking->getHourlyPrice()?->cents());
    }

    public function testFrozenPriceIsRoundedHalfUpToTheCent(): void
    {
        $service = ServiceFixture::service(hourlyPriceCents: 3333);

        $halfHour = Booking::create(UserId::fromInt(1), TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 14:30')), $service);
        $ninety = Booking::create(UserId::fromInt(1), TimeSlot::create(new \DateTimeImmutable('+1 day 16:00'), new \DateTimeImmutable('+1 day 17:30')), $service);

        $this->assertSame(1667, $halfHour->getPrice()?->cents(), '1666,5 centimes arrondis au-dessus');
        $this->assertSame(5000, $ninety->getPrice()?->cents(), '4999,5 centimes arrondis au-dessus');
    }

    public function testBookingOfAServiceWithoutPriceHasNoFrozenPrice(): void
    {
        $service = ServiceFixture::service(hourlyPriceCents: null);
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        $booking = Booking::create(UserId::fromInt(1), $slot, $service);
        // Le service reçoit un tarif ensuite : la réservation reste sans prix
        $service->changeHourlyPrice(Money::fromCents(5000));

        $this->assertNull($booking->getPrice());
        $this->assertNull($booking->getHourlyPrice());
    }

    public function testFreeServiceGivesAZeroPriceNotNull(): void
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        $booking = Booking::create(UserId::fromInt(1), $slot, ServiceFixture::service(hourlyPriceCents: 0));

        $this->assertSame(0, $booking->getPrice()?->cents());
    }

    public function testInactiveServiceCannotBeBooked(): void
    {
        $service = ServiceFixture::service();
        $service->deactivate();
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        $this->expectException(ServiceNotBookableException::class);

        Booking::create(UserId::fromInt(1), $slot, $service);
    }

    public function testSessionShorterThanTheServiceMinimumIsRefused(): void
    {
        $service = ServiceFixture::service(minDurationMinutes: 120);
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:30'));

        $this->expectException(ServiceNotBookableException::class);
        $this->expectExceptionMessage('La durée minimale d\'une séance « Enregistrement » est de 2 h (séance demandée : 1 h 30).');

        Booking::create(UserId::fromInt(1), $slot, $service);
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

    public function testANewBookingIsConfirmed(): void
    {
        $booking = self::tomorrowBooking();

        $this->assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
        $this->assertFalse($booking->isCancelled());
        $this->assertNull($booking->getCancelledAt());
    }

    public function testCustomerCanCancelMoreThan48HoursBefore(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $now = new \DateTimeImmutable('2030-06-08 13:59');

        $booking->cancelByCustomer($now);

        $this->assertSame(BookingStatus::CANCELLED, $booking->getStatus());
        $this->assertTrue($booking->isCancelled());
        $this->assertSame($now, $booking->getCancelledAt());
        $this->assertSame($now, $booking->getUpdatedAt());
    }

    public function testCustomerCanCancelExactly48HoursBefore(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');

        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-08 14:00'));

        $this->assertTrue($booking->isCancelled());
    }

    public function testCustomerCannotCancelLessThan48HoursBefore(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');

        try {
            $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-08 14:01'));
            $this->fail('CancellationDeadlinePassedException attendue');
        } catch (CancellationDeadlinePassedException) {
        }

        $this->assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
        $this->assertNull($booking->getCancelledAt());
    }

    public function testCustomerCannotCancelAStartedOrPastSession(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');

        $this->expectException(CancellationDeadlinePassedException::class);

        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-10 14:30'));
    }

    public function testTheDeadlineDoesNotDependOnTheTimezoneOfNow(): void
    {
        // 14:00 à Paris (UTC+2 en juin) = 12:00 UTC : 48 h avant, il est 12:00 UTC le 8 juin
        $booking = self::bookingStartingAt('2030-06-10 14:00', 'Europe/Paris');

        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-08 12:00', new \DateTimeZone('UTC')));

        $this->assertTrue($booking->isCancelled());
    }

    public function testCustomerCannotCancelTwice(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-01 10:00'));

        $this->expectException(BookingAlreadyCancelledException::class);

        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-01 10:05'));
    }

    public function testAdminCanCancelAtAnyTime(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        // Séance déjà commencée : refusé au client, permis au studio
        $now = new \DateTimeImmutable('2030-06-10 14:30');

        $booking->cancelByAdmin($now);

        $this->assertSame(BookingStatus::CANCELLED, $booking->getStatus());
        $this->assertSame($now, $booking->getCancelledAt());
    }

    public function testAdminCancellationDefaultsToNow(): void
    {
        $booking = self::tomorrowBooking();
        $before = new \DateTimeImmutable();

        $booking->cancelByAdmin();

        $this->assertGreaterThanOrEqual($before, $booking->getCancelledAt());
    }

    public function testAdminCannotCancelAnAlreadyCancelledBooking(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-01 10:00'));

        try {
            $booking->cancelByAdmin(new \DateTimeImmutable('2030-06-02 10:00'));
            $this->fail('BookingAlreadyCancelledException attendue');
        } catch (BookingAlreadyCancelledException) {
        }

        $this->assertEquals(new \DateTimeImmutable('2030-06-01 10:00'), $booking->getCancelledAt(), 'date de la première annulation conservée');
    }

    public function testCustomerCannotCancelABookingCancelledByTheStudio(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $booking->cancelByAdmin(new \DateTimeImmutable('2030-06-01 10:00'));

        $this->expectException(BookingAlreadyCancelledException::class);

        $booking->cancelByCustomer(new \DateTimeImmutable('2030-06-01 11:00'));
    }

    private static function bookingStartingAt(string $start, ?string $timezone = null): Booking
    {
        $tz = null === $timezone ? null : new \DateTimeZone($timezone);
        $startAt = new \DateTimeImmutable($start, $tz);

        return Booking::create(UserId::fromInt(1), TimeSlot::create($startAt, $startAt->modify('+1 hour')), ServiceFixture::service());
    }

    private static function tomorrowBooking(): Booking
    {
        $slot = TimeSlot::create(new \DateTimeImmutable('+1 day 14:00'), new \DateTimeImmutable('+1 day 15:00'));

        return Booking::create(UserId::fromInt(1), $slot, ServiceFixture::service());
    }
}
