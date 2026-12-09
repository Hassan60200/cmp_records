<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\BookingOrigin;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\InvalidInternalNoteException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\ValueObject\InternalNote;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;

/**
 * Saisie manuelle par le studio (Booking::recordByStudio) et note interne (Booking::annotate, InternalNote).
 */
final class BookingStudioEntryTest extends TestCase
{
    public function testStudioEntryIsConfirmedWithAdminOriginAndFrozenPrice(): void
    {
        // Service avec prix : sur le site, la réservation serait PENDING (acompte en ligne) ; saisie studio : CONFIRMED
        $booking = Booking::recordByStudio(UserId::fromInt(3), self::slot(), ServiceFixture::service(hourlyPriceCents: 4550));

        $this->assertSame(BookingStatus::CONFIRMED, $booking->getStatus());
        $this->assertSame(BookingOrigin::ADMIN, $booking->getOrigin());
        $this->assertTrue($booking->isRecordedByStudio());
        $this->assertTrue($booking->getOrigin()->depositDueAtStudio());
        $this->assertSame(9100, $booking->getPrice()?->cents(), '45,50 €/h × 2 h, figé comme sur le site');
        $this->assertTrue($booking->belongsTo(UserId::fromInt(3)));
        $this->assertNull($booking->getInternalNote());
    }

    public function testWebsiteBookingKeepsTheWebsiteOrigin(): void
    {
        $booking = Booking::create(UserId::fromInt(3), self::slot(), ServiceFixture::service());

        $this->assertSame(BookingOrigin::WEBSITE, $booking->getOrigin());
        $this->assertFalse($booking->isRecordedByStudio());
        $this->assertFalse($booking->getOrigin()->depositDueAtStudio());
    }

    public function testStudioEntryCannotBeInThePast(): void
    {
        $this->expectException(InvalidBookingException::class);

        Booking::recordByStudio(UserId::fromInt(3), TimeSlot::create(new \DateTimeImmutable('-1 day 10:00'), new \DateTimeImmutable('-1 day 11:00')), ServiceFixture::service());
    }

    public function testStudioEntryRequiresAnActiveService(): void
    {
        $service = ServiceFixture::service();
        $service->deactivate();

        $this->expectException(ServiceNotBookableException::class);

        Booking::recordByStudio(UserId::fromInt(3), self::slot(), $service);
    }

    public function testStudioEntryRespectsTheMinimumDuration(): void
    {
        $this->expectException(ServiceNotBookableException::class);

        Booking::recordByStudio(UserId::fromInt(3), self::slot(), ServiceFixture::service(minDurationMinutes: 180));
    }

    public function testAnnotateSetsReplacesAndClearsTheNoteWithoutTouchingUpdatedAt(): void
    {
        $booking = Booking::create(UserId::fromInt(3), self::slot(), ServiceFixture::service());

        $booking->annotate(InternalNote::fromNullable('  Vient avec un batteur  '));
        $this->assertSame('Vient avec un batteur', $booking->getInternalNote()?->toString(), 'espaces retirés');

        $booking->annotate(InternalNote::fromNullable('Reste 50 € à régler'));
        $this->assertSame('Reste 50 € à régler', $booking->getInternalNote()?->toString());

        $booking->annotate(InternalNote::fromNullable(null));
        $this->assertNull($booking->getInternalNote());

        $booking->annotate(InternalNote::fromNullable('x'));
        $booking->annotate(InternalNote::fromNullable('   '));
        $this->assertNull($booking->getInternalNote(), 'note vide = effacement');

        $this->assertNull($booking->getUpdatedAt(), 'updatedAt (visible du client) inchangé');
    }

    public function testCancelledBookingCanStillBeAnnotated(): void
    {
        $booking = Booking::create(UserId::fromInt(3), self::slot(), ServiceFixture::service());
        $booking->cancelByAdmin();

        $booking->annotate(InternalNote::fromString('Annulée par téléphone'));

        $this->assertSame('Annulée par téléphone', $booking->getInternalNote()?->toString());
    }

    public function testNoteLengthIsCountedInCharactersNotBytes(): void
    {
        // 1000 caractères multioctets (2000 octets en UTF-8) : accepté
        $note = InternalNote::fromString(str_repeat('é', InternalNote::MAX_LENGTH));
        $this->assertSame(1000, mb_strlen($note->toString()));

        $this->expectException(InvalidInternalNoteException::class);
        $this->expectExceptionMessage('1000 caractères');
        InternalNote::fromString(str_repeat('é', InternalNote::MAX_LENGTH + 1));
    }

    public function testLengthIsCheckedAfterTrimming(): void
    {
        $note = InternalNote::fromNullable(' '.str_repeat('a', 1000).' ');

        $this->assertSame(1000, \strlen((string) $note?->toString()));
    }

    public function testEmptyNoteCannotBeBuiltExplicitly(): void
    {
        $this->expectException(InvalidInternalNoteException::class);

        InternalNote::fromString(" \n ");
    }

    private static function slot(): TimeSlot
    {
        return TimeSlot::create(new \DateTimeImmutable('+3 days 14:00'), new \DateTimeImmutable('+3 days 16:00'));
    }
}
