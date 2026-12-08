<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\CancelBookingsOfDeletedAccount\CancelBookingsOfDeletedAccountCommand;
use App\Booking\Application\Command\CancelBookingsOfDeletedAccount\CancelBookingsOfDeletedAccountHandler;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\DepositFixture;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Suppression du compte : seules les séances à venir et non annulées sont annulées (même à moins de 48 h),
 * chacune confirmée par e-mail ; rejouable sans doublon.
 */
final class CancelBookingsOfDeletedAccountHandlerTest extends TestCase
{
    public function testOnlyUpcomingActiveBookingsAreCancelledAndNotified(): void
    {
        $now = new \DateTimeImmutable('2030-06-10 12:00', new \DateTimeZone('Europe/Paris'));
        $inTwoHours = self::book('2030-06-10 14:00');
        $nextWeek = self::book('2030-06-17 10:00');
        $inProgress = self::book('2030-06-10 11:30');
        $past = self::book('2030-06-01 10:00');
        $alreadyCancelled = self::book('2030-06-20 10:00');
        $alreadyCancelled->cancelByAdmin(new \DateTimeImmutable('2030-06-05 10:00'));

        $repository = new DeletedAccountBookingRepository([$inTwoHours, $nextWeek, $inProgress, $past, $alreadyCancelled]);
        $notifier = new RecordingCancelNotifier();
        $handler = new CancelBookingsOfDeletedAccountHandler($repository, $notifier, DepositFixture::noDeposit());

        $count = $handler(new CancelBookingsOfDeletedAccountCommand(UserId::fromInt(7), $now));

        $this->assertSame(2, $count);
        $this->assertTrue($inTwoHours->isCancelled(), 'à moins de 48 h : annulée quand même');
        $this->assertTrue($nextWeek->isCancelled());
        $this->assertFalse($inProgress->isCancelled(), 'séance commencée : historique');
        $this->assertFalse($past->isCancelled());
        $this->assertSame([$inTwoHours, $nextWeek], $repository->saved);
        $this->assertSame(['cancelledAfterAccountDeletion', 'cancelledAfterAccountDeletion'], $notifier->calls);

        // Rejouée (échec d'une étape suivante) : rien de plus
        $this->assertSame(0, $handler(new CancelBookingsOfDeletedAccountCommand(UserId::fromInt(7), $now)));
        $this->assertCount(2, $notifier->calls);
    }

    private static function book(string $start): Booking
    {
        // Booking::create refuse un créneau passé (par rapport à l'heure réelle) : on part d'une date lointaine
        $booking = Booking::create(
            UserId::fromInt(7),
            TimeSlot::create(new \DateTimeImmutable('2099-01-01 10:00'), new \DateTimeImmutable('2099-01-01 11:00')),
            ServiceFixture::service(),
        );
        $startAt = new \DateTimeImmutable($start);
        (new \ReflectionProperty(Booking::class, 'slot'))->setValue($booking, TimeSlot::create($startAt, $startAt->modify('+1 hour')));

        return $booking;
    }
}

final class DeletedAccountBookingRepository implements BookingRepositoryInterface
{
    /** @var list<Booking> */
    public array $saved = [];

    /**
     * @param list<Booking> $bookings
     */
    public function __construct(private readonly array $bookings) {}

    public function save(Booking $booking): void { $this->saved[] = $booking; }
    public function findById(Uuid $id): ?Booking { return null; }
    public function findByUser(UserId $userId): array { return $this->bookings; }
    public function isSlotTaken(TimeSlot $slot): bool { return false; }
    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array { return []; }
}
