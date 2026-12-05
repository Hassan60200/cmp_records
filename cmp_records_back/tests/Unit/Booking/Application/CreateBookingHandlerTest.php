<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\CreateBooking\CreateBookingCommand;
use App\Booking\Application\Command\CreateBooking\CreateBookingHandler;
use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\ServiceType;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Le contrôle de chevauchement et l'enregistrement se font sous le verrou ; l'e-mail part après.
 */
final class CreateBookingHandlerTest extends TestCase
{
    /** @var list<string> */
    private array $journal = [];
    private bool $lockAvailable = true;
    private bool $slotTaken = false;

    public function testCheckAndSaveRunInsideTheLockAndNotificationAfter(): void
    {
        $this->handler()(self::command());

        $this->assertSame(['lock:start', 'isSlotTaken', 'save', 'lock:end', 'notify'], $this->journal);
    }

    public function testTakenSlotIsRefusedWithoutSavingNorNotifying(): void
    {
        $this->slotTaken = true;

        try {
            $this->handler()(self::command());
            $this->fail('SlotAlreadyTakenException attendue');
        } catch (SlotAlreadyTakenException) {
        }

        $this->assertSame(['lock:start', 'isSlotTaken', 'lock:rollback'], $this->journal);
    }

    public function testUnavailableLockPreventsTheBooking(): void
    {
        $this->lockAvailable = false;

        $this->expectException(BookingSlotLockUnavailableException::class);

        try {
            $this->handler()(self::command());
        } finally {
            $this->assertSame([], $this->journal);
        }
    }

    private function handler(): CreateBookingHandler
    {
        $test = $this;

        $repository = new class($test) implements BookingRepositoryInterface {
            public function __construct(private readonly CreateBookingHandlerTest $test) {}
            public function save(Booking $booking): void { $this->test->log('save'); }
            public function findById(Uuid $id): ?Booking { return null; }
            public function findByUser(UserId $userId): array { return []; }
            public function isSlotTaken(TimeSlot $slot): bool { $this->test->log('isSlotTaken'); return $this->test->isSlotTaken(); }
            public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array { return []; }
        };

        $notifier = new class($test) implements BookingNotifierInterface {
            public function __construct(private readonly CreateBookingHandlerTest $test) {}
            public function bookingConfirmed(Booking $booking): void { $this->test->log('notify'); }
            public function bookingCancelled(Booking $booking): void {}
            public function bookingCancellationConfirmed(Booking $booking): void {}
            public function bookingReminder(Booking $booking): void {}
        };

        $lock = new class($test) implements BookingSlotLockInterface {
            public function __construct(private readonly CreateBookingHandlerTest $test) {}
            public function synchronized(callable $operation): mixed
            {
                if (!$this->test->isLockAvailable()) {
                    throw new BookingSlotLockUnavailableException();
                }
                $this->test->log('lock:start');
                try {
                    $result = $operation();
                } catch (\Throwable $e) {
                    $this->test->log('lock:rollback');
                    throw $e;
                }
                $this->test->log('lock:end');

                return $result;
            }
        };

        return new CreateBookingHandler($repository, $notifier, $lock);
    }

    public function log(string $entry): void
    {
        $this->journal[] = $entry;
    }

    public function isSlotTaken(): bool
    {
        return $this->slotTaken;
    }

    public function isLockAvailable(): bool
    {
        return $this->lockAvailable;
    }

    private static function command(): CreateBookingCommand
    {
        return new CreateBookingCommand(
            UserId::fromInt(1),
            new \DateTimeImmutable('+1 day 10:00'),
            new \DateTimeImmutable('+1 day 11:00'),
            ServiceType::RECORDING,
        );
    }
}
