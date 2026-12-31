<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\CreateBookingByAdmin\CreateBookingByAdminCommand;
use App\Booking\Application\Command\CreateBookingByAdmin\CreateBookingByAdminHandler;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Application\Port\CustomerDirectoryInterface;
use App\Booking\Application\Service\BookingSlotReservation;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Enum\BookingOrigin;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\ClosureReason;
use App\Booking\Domain\Exception\BookingCustomerNotFoundException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\InMemoryPaymentRepository;
use App\Tests\Unit\Booking\InMemoryServiceRepository;
use App\Tests\Unit\Booking\RecordingBookingNotifier;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Saisie manuelle par le studio : mêmes règles que le site, dérogation limitée aux horaires de la semaine type.
 * Horaires par défaut (09:00-22:00 tous les jours).
 */
final class CreateBookingByAdminHandlerTest extends TestCase
{
    /** @var list<Booking> */
    private array $saved = [];
    /** @var list<StudioClosure> */
    private array $closureList = [];
    private bool $slotTaken = false;
    private bool $customerActive = true;
    private ?InMemoryServiceRepository $services = null;
    private InMemoryPaymentRepository $payments;
    private RecordingBookingNotifier $notifier;

    protected function setUp(): void
    {
        $this->payments = new InMemoryPaymentRepository();
        $this->notifier = new RecordingBookingNotifier();
    }

    public function testStudioEntryIsConfirmedWithoutPaymentAndTheCustomerIsNotified(): void
    {
        // Service avec prix : sur le site, acompte en ligne ; ici, ni paiement ni session
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 4550)]);

        $created = $this->handler()(self::command('10:00', '12:00'));

        $this->assertSame(BookingStatus::CONFIRMED, $created->status);
        $this->assertSame(9100, $created->priceCents);
        $this->assertNull($created->paymentUrl);
        $this->assertCount(1, $this->saved);
        $this->assertSame(BookingOrigin::ADMIN, $this->saved[0]->getOrigin());
        $this->assertSame([], $this->payments->saved);
        $this->assertSame(['confirmed'], $this->notifier->calls);
    }

    public function testOutsideOpeningHoursIsRefusedWithoutOverride(): void
    {
        $this->expectException(SlotNotBookableException::class);

        try {
            $this->handler()(self::command('07:00', '09:00'));
        } finally {
            $this->assertSame([], $this->saved);
            $this->assertSame([], $this->notifier->calls);
        }
    }

    public function testOverrideAcceptsASlotOutsideOpeningHours(): void
    {
        $created = $this->handler()(self::command('22:00', '23:30', override: true));

        $this->assertSame(BookingStatus::CONFIRMED, $created->status);
        $this->assertCount(1, $this->saved);
    }

    public function testOverrideNeverAllowsAnOverlap(): void
    {
        $this->slotTaken = true;

        $this->expectException(SlotAlreadyTakenException::class);

        try {
            $this->handler()(self::command('22:00', '23:00', override: true));
        } finally {
            $this->assertSame([], $this->saved);
            $this->assertSame([], $this->notifier->calls);
        }
    }

    public function testOverrideDoesNotLiftExceptionalClosures(): void
    {
        $day = new \DateTimeImmutable('+5 days');
        $this->closureList = [StudioClosure::forFullDays($day, $day, ClosureReason::VACATION, null, new \DateTimeImmutable())];

        $this->expectException(SlotNotBookableException::class);
        $this->expectExceptionMessage('Le studio est fermé');

        $this->handler()(self::command('07:00', '08:00', override: true));
    }

    public function testOverrideDoesNotLiftTheGrid(): void
    {
        $this->expectException(SlotNotBookableException::class);
        $this->expectExceptionMessage('tranches de 30 minutes');

        $this->handler()(self::command('22:15', '23:00', override: true));
    }

    public function testOverrideDoesNotAllowAPastSlot(): void
    {
        $this->expectException(InvalidBookingException::class);

        $this->handler()(new CreateBookingByAdminCommand(UserId::fromInt(5), 'recording', new \DateTimeImmutable('-1 day 10:00'), new \DateTimeImmutable('-1 day 11:00'), true));
    }

    public function testOverrideDoesNotLiftTheMinimumDuration(): void
    {
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(minDurationMinutes: 120)]);

        $this->expectException(ServiceNotBookableException::class);

        $this->handler()(self::command('22:00', '23:00', override: true));
    }

    public function testUnknownOrDeletedCustomerIsRefusedBeforeAnything(): void
    {
        $this->customerActive = false;

        $this->expectException(BookingCustomerNotFoundException::class);

        try {
            $this->handler()(self::command('10:00', '11:00'));
        } finally {
            $this->assertSame([], $this->saved);
        }
    }

    public function testInactiveServiceIsRefused(): void
    {
        $service = ServiceFixture::service();
        $service->deactivate();
        $this->services = new InMemoryServiceRepository([$service]);

        $this->expectException(ServiceNotBookableException::class);

        $this->handler()(self::command('10:00', '11:00'));
    }

    private function handler(): CreateBookingByAdminHandler
    {
        $test = $this;
        $repository = new class($test) implements BookingRepositoryInterface {
            public function __construct(private readonly CreateBookingByAdminHandlerTest $test) {}
            public function save(Booking $booking): void
            {
                (new \ReflectionProperty(Booking::class, 'number'))->setValue($booking, 7);
                $this->test->recordSave($booking);
            }
            public function findById(Uuid $id): ?Booking { return null; }
            public function findByUser(UserId $userId): array { return []; }
            public function isSlotTaken(TimeSlot $slot): bool { return $this->test->isSlotTaken(); }
            public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array { return []; }
        };
        $lock = new class implements BookingSlotLockInterface {
            public function synchronized(callable $operation): mixed { return $operation(); }
        };
        $openingHours = new class implements OpeningHoursRepositoryInterface {
            public function get(): WeeklyOpeningHours { return WeeklyOpeningHours::byDefault(); }
            public function save(WeeklyOpeningHours $openingHours): void {}
        };
        $closures = new class($this->closureList) implements StudioClosureRepositoryInterface {
            /** @param list<StudioClosure> $closures */
            public function __construct(private readonly array $closures) {}
            public function save(StudioClosure $closure): void {}
            public function remove(StudioClosure $closure): void {}
            public function findById(Uuid $id): ?StudioClosure { return null; }
            public function findOverlapping(\DateTimeImmutable $start, \DateTimeImmutable $end): array { return $this->closures; }
            public function findAll(): array { return $this->closures; }
        };
        $customers = new class($this->customerActive) implements CustomerDirectoryInterface {
            public function __construct(private readonly bool $active) {}
            public function isActiveCustomer(UserId $userId): bool { return $this->active; }
        };

        return new CreateBookingByAdminHandler(
            $customers,
            $this->services ?? new InMemoryServiceRepository([ServiceFixture::service()]),
            new BookingSlotReservation($repository, $lock, $openingHours, $closures, new BookableSlotPolicy(), $this->payments),
            $this->notifier,
        );
    }

    public function recordSave(Booking $booking): void
    {
        $this->saved[] = $booking;
    }

    public function isSlotTaken(): bool
    {
        return $this->slotTaken;
    }

    private static function command(string $start, string $end, bool $override = false): CreateBookingByAdminCommand
    {
        $day = (new \DateTimeImmutable('+5 days'))->format('Y-m-d');

        return new CreateBookingByAdminCommand(
            UserId::fromInt(5),
            'recording',
            new \DateTimeImmutable($day.' '.$start),
            new \DateTimeImmutable($day.' '.$end),
            $override,
        );
    }
}
