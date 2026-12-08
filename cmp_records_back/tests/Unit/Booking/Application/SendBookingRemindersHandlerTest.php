<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersCommand;
use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersHandler;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\Uid\Uuid;

/**
 * Rappels de la veille : seulement les séances de demain (fuseau du studio), une seule fois par réservation,
 * et un envoi en échec n'empêche pas les autres (il n'est pas marqué, donc retenté au passage suivant).
 */
final class SendBookingRemindersHandlerTest extends TestCase
{
    private const TZ = 'Europe/Paris';

    private InMemoryReminderBookingRepository $repository;
    private RecordingReminderNotifier $notifier;
    private RecordingLogger $logger;

    protected function setUp(): void
    {
        $this->repository = new InMemoryReminderBookingRepository();
        $this->notifier = new RecordingReminderNotifier();
        $this->logger = new RecordingLogger();
    }

    public function testOnlyBookingsStartingTomorrowAreReminded(): void
    {
        $today = $this->book('2030-06-10 20:00', '2030-06-10 21:00');
        $tomorrowMidnight = $this->book('2030-06-11 00:00', '2030-06-11 01:00');
        $tomorrowEvening = $this->book('2030-06-11 23:30', '2030-06-12 00:30');
        $afterTomorrow = $this->book('2030-06-12 00:00', '2030-06-12 01:00');

        $report = $this->handler()(new SendBookingRemindersCommand(self::at('2030-06-10 18:00')));

        $this->assertSame([$tomorrowMidnight, $tomorrowEvening], $this->notifier->reminded);
        $this->assertSame(2, $report->sent);
        $this->assertSame(0, $report->failed);
        $this->assertEquals(self::at('2030-06-11 00:00'), $report->from);
        $this->assertEquals(self::at('2030-06-12 00:00'), $report->to);
        $this->assertTrue($tomorrowMidnight->isReminderSent());
        $this->assertTrue($tomorrowEvening->isReminderSent());
        $this->assertFalse($today->isReminderSent());
        $this->assertFalse($afterTomorrow->isReminderSent());
    }

    public function testTomorrowIsComputedInTheStudioTimezone(): void
    {
        // 23:30 UTC le 10 juin = 01:30 le 11 juin à Paris : « demain » est donc le 12 juin
        $now = new \DateTimeImmutable('2030-06-10 23:30', new \DateTimeZone('UTC'));
        $june12 = $this->book('2030-06-12 10:00', '2030-06-12 11:00');
        $this->book('2030-06-11 10:00', '2030-06-11 11:00');

        $this->handler()(new SendBookingRemindersCommand($now->setTimezone(new \DateTimeZone(self::TZ))));

        $this->assertSame([$june12], $this->notifier->reminded);
    }

    public function testWindowCoversTheWholeDayAcrossDaylightSavingChange(): void
    {
        // Passage à l'heure d'été le dimanche 31 mars 2030 : la journée ne dure que 23 h
        $report = $this->handler()(new SendBookingRemindersCommand(self::at('2030-03-30 18:00')));

        $this->assertSame('2030-03-31T00:00:00+01:00', $report->from->format(\DATE_ATOM));
        $this->assertSame('2030-04-01T00:00:00+02:00', $report->to->format(\DATE_ATOM));
    }

    public function testAlreadyRemindedBookingsAreNotRemindedAgain(): void
    {
        $alreadyReminded = $this->book('2030-06-11 10:00', '2030-06-11 11:00');
        $alreadyReminded->markReminderSent(self::at('2030-06-10 09:00'));
        $notYet = $this->book('2030-06-11 14:00', '2030-06-11 15:00');

        $handler = $this->handler();
        $first = $handler(new SendBookingRemindersCommand(self::at('2030-06-10 18:00')));
        $second = $handler(new SendBookingRemindersCommand(self::at('2030-06-10 18:30')));

        $this->assertSame([$notYet], $this->notifier->reminded);
        $this->assertSame(1, $first->sent);
        $this->assertSame(0, $second->due);
        $this->assertSame(0, $second->sent);
    }

    public function testAFailedReminderDoesNotBlockTheOthersAndIsNotMarkedSent(): void
    {
        $first = $this->book('2030-06-11 09:00', '2030-06-11 10:00');
        $failing = $this->book('2030-06-11 11:00', '2030-06-11 12:00');
        $last = $this->book('2030-06-11 14:00', '2030-06-11 15:00');
        $this->notifier->failFor = $failing->getId();

        $report = $this->handler()(new SendBookingRemindersCommand(self::at('2030-06-10 18:00')));

        $this->assertSame([$first, $last], $this->notifier->reminded);
        $this->assertSame(3, $report->due);
        $this->assertSame(2, $report->sent);
        $this->assertSame(1, $report->failed);
        $this->assertTrue($first->isReminderSent());
        $this->assertFalse($failing->isReminderSent(), 'retenté au prochain passage');
        $this->assertTrue($last->isReminderSent());
        $this->assertSame([$first, $last], $this->repository->saved, 'seuls les rappels envoyés sont enregistrés');
        $this->assertCount(1, $this->logger->errors);

        // Passage suivant : seule la réservation en échec est retentée
        $this->notifier->failFor = null;
        $retry = $this->handler()(new SendBookingRemindersCommand(self::at('2030-06-10 19:00')));

        $this->assertSame(1, $retry->sent);
        $this->assertTrue($failing->isReminderSent());
        $this->assertSame([$first, $last, $failing], $this->notifier->reminded);
    }

    public function testDryRunSendsAndRecordsNothing(): void
    {
        $booking = $this->book('2030-06-11 10:00', '2030-06-11 11:00');

        $report = $this->handler()(new SendBookingRemindersCommand(self::at('2030-06-10 18:00'), dryRun: true));

        $this->assertTrue($report->dryRun);
        $this->assertSame(1, $report->due);
        $this->assertSame(0, $report->sent);
        $this->assertSame([], $this->notifier->reminded);
        $this->assertSame([], $this->repository->saved);
        $this->assertFalse($booking->isReminderSent());
    }

    private function handler(): SendBookingRemindersHandler
    {
        return new SendBookingRemindersHandler($this->repository, $this->notifier, $this->logger);
    }

    private function book(string $start, string $end): Booking
    {
        $booking = Booking::create(UserId::fromInt(1), TimeSlot::create(self::at($start), self::at($end)), ServiceFixture::service());
        $this->repository->bookings[] = $booking;

        return $booking;
    }

    private static function at(string $datetime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($datetime, new \DateTimeZone(self::TZ));
    }
}

/**
 * Même sélection que DoctrineBookingRepository::findAwaitingReminder.
 */
final class InMemoryReminderBookingRepository implements BookingRepositoryInterface
{
    /** @var list<Booking> */
    public array $bookings = [];
    /** @var list<Booking> */
    public array $saved = [];

    public function save(Booking $booking): void { $this->saved[] = $booking; }
    public function findById(Uuid $id): ?Booking { return null; }
    public function findByUser(UserId $userId): array { return []; }
    public function isSlotTaken(TimeSlot $slot): bool { return false; }

    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $due = array_values(array_filter(
            $this->bookings,
            static fn (Booking $b): bool => !$b->isReminderSent()
                && $b->getSlot()->getStartAt() >= $from
                && $b->getSlot()->getStartAt() < $to,
        ));
        usort($due, static fn (Booking $a, Booking $b): int => $a->getSlot()->getStartAt() <=> $b->getSlot()->getStartAt());

        return $due;
    }
}

final class RecordingReminderNotifier implements BookingNotifierInterface
{
    /** @var list<Booking> */
    public array $reminded = [];
    public ?Uuid $failFor = null;

    public function bookingConfirmed(Booking $booking): void {}
    public function bookingCancelled(Booking $booking): void {}
    public function bookingCancellationConfirmed(Booking $booking): void {}
    public function bookingCancelledAfterAccountDeletion(Booking $booking): void {}
    public function bookingPaymentExpired(Booking $booking): void {}
    public function latePaymentRefunded(Booking $booking): void {}

    public function bookingReminder(Booking $booking): void
    {
        if (null !== $this->failFor && $this->failFor->equals($booking->getId())) {
            throw new \RuntimeException('SMTP indisponible');
        }

        $this->reminded[] = $booking;
    }
}

final class RecordingLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $errors = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        if ('error' === $level) {
            $this->errors[] = (string) $message;
        }
    }
}
