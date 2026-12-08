<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingAlreadyStartedException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;

/**
 * Booking::cancelBecauseAccountDeleted : toutes les séances à venir, sans délai de 48 h ; jamais l'historique.
 * $now est l'heure courante du studio (heure murale de Paris).
 */
final class BookingAccountDeletionTest extends TestCase
{
    public function testAnUpcomingSessionIsCancelledEvenWithin48Hours(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $now = new \DateTimeImmutable('2030-06-10 09:00', new \DateTimeZone('Europe/Paris'));

        // Refusé au client par la règle des 48 h…
        try {
            $booking->cancelByCustomer($now);
            $this->fail('CancellationDeadlinePassedException attendue');
        } catch (CancellationDeadlinePassedException) {
        }

        // … mais la suppression du compte annule quand même la séance
        $booking->cancelBecauseAccountDeleted($now);

        $this->assertSame(BookingStatus::CANCELLED, $booking->getStatus());
        $this->assertSame($now, $booking->getCancelledAt());
        $this->assertSame($now, $booking->getUpdatedAt());
    }

    public function testAStartedSessionIsNotCancelled(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');

        try {
            $booking->cancelBecauseAccountDeleted(new \DateTimeImmutable('2030-06-10 14:00', new \DateTimeZone('Europe/Paris')));
            $this->fail('BookingAlreadyStartedException attendue');
        } catch (BookingAlreadyStartedException) {
        }

        $this->assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
        $this->assertNull($booking->getCancelledAt());
    }

    public function testAnAlreadyCancelledBookingIsRefused(): void
    {
        $booking = self::bookingStartingAt('2030-06-10 14:00');
        $booking->cancelByAdmin(new \DateTimeImmutable('2030-06-01 10:00'));

        $this->expectException(BookingAlreadyCancelledException::class);

        $booking->cancelBecauseAccountDeleted(new \DateTimeImmutable('2030-06-02 10:00'));
    }

    public function testUpcomingComparesStudioWallClockTimes(): void
    {
        // Début stocké sans fuseau (relu dans le fuseau PHP par défaut, ici UTC) : 14:00 = 14:00 au studio
        $booking = self::bookingStartingAt('2030-06-10 14:00', 'UTC');

        // 13:59 et 14:00 heure de Paris, quel que soit le fuseau porté par le début
        $this->assertTrue($booking->isUpcoming(new \DateTimeImmutable('2030-06-10 13:59', new \DateTimeZone('Europe/Paris'))));
        $this->assertFalse($booking->isUpcoming(new \DateTimeImmutable('2030-06-10 14:00', new \DateTimeZone('Europe/Paris'))));
    }

    private static function bookingStartingAt(string $start, ?string $timezone = null): Booking
    {
        $startAt = new \DateTimeImmutable($start, null === $timezone ? null : new \DateTimeZone($timezone));

        return Booking::create(UserId::fromInt(1), TimeSlot::create($startAt, $startAt->modify('+1 hour')), ServiceFixture::service());
    }
}
