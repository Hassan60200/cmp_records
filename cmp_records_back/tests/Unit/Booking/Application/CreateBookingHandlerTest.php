<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\CreateBooking\CreateBookingCommand;
use App\Booking\Application\Command\CreateBooking\CreateBookingHandler;
use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Application\Port\BookingSlotLockInterface;
use App\Booking\Application\Service\BookingSlotReservation;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\StudioClosure;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Policy\BookableSlotPolicy;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\Repository\OpeningHoursRepositoryInterface;
use App\Booking\Domain\Repository\StudioClosureRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Domain\ValueObject\WeeklyOpeningHours;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Support\Payment\FakePaymentGateway;
use App\Tests\Unit\Booking\InMemoryPaymentRepository;
use App\Tests\Unit\Booking\InMemoryServiceRepository;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Le contrôle de chevauchement et l'enregistrement se font sous le verrou ; l'e-mail part après.
 */
final class CreateBookingHandlerTest extends TestCase
{
    /** @var list<string> */
    private array $journal = [];
    private ?InMemoryServiceRepository $services = null;
    private int $depositPercent = 30;
    private bool $lockAvailable = true;
    private bool $slotTaken = false;
    private InMemoryPaymentRepository $payments;
    public ?Booking $lastSaved = null;

    protected function setUp(): void
    {
        $this->payments = new InMemoryPaymentRepository();
        FakePaymentGateway::reset();
    }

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

    public function testSlotOutsideOpeningHoursIsRefusedBeforeTakingTheLock(): void
    {
        $this->expectException(SlotNotBookableException::class);

        try {
            $this->handler()(new CreateBookingCommand(
                UserId::fromInt(1),
                new \DateTimeImmutable('+1 day 07:00'),
                new \DateTimeImmutable('+1 day 08:00'),
                'recording',
            ));
        } finally {
            $this->assertSame([], $this->journal);
        }
    }

    public function testUnknownServiceIsRefusedBeforeTakingTheLock(): void
    {
        $this->expectException(ServiceNotBookableException::class);
        $this->expectExceptionMessage('Service inconnu : "karaoke".');

        try {
            $this->handler()(self::command('karaoke'));
        } finally {
            $this->assertSame([], $this->journal);
        }
    }

    public function testInactiveServiceIsRefusedBeforeTakingTheLock(): void
    {
        $service = ServiceFixture::service();
        $service->deactivate();
        $this->services = new InMemoryServiceRepository([$service]);

        $this->expectException(ServiceNotBookableException::class);

        try {
            $this->handler()(self::command());
        } finally {
            $this->assertSame([], $this->journal);
        }
    }

    public function testCreatedBookingCarriesItsFrozenPrice(): void
    {
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 4550)]);

        $created = $this->handler()(self::command());

        $this->assertSame(4550, $created->priceCents);
    }

    public function testUnpricedServiceIsConfirmedWithoutPayment(): void
    {
        $created = $this->handler()(self::command());

        $this->assertSame(BookingStatus::CONFIRMED, $created->status);
        $this->assertNull($created->depositCents);
        $this->assertNull($created->paymentUrl);
        $this->assertSame([], $this->payments->saved);
        $this->assertSame([], FakePaymentGateway::sessions());
    }

    public function testPricedServiceIsPendingWithACheckoutSessionAndNoConfirmationYet(): void
    {
        // 45,50 €/h × 1 h, acompte 30 % = 13,65 €
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 4550)]);
        $now = new \DateTimeImmutable('2030-01-01 12:00:00', new \DateTimeZone('Europe/Paris'));

        $created = $this->handler()(self::command(now: $now));

        $this->assertSame(BookingStatus::PENDING, $created->status);
        $this->assertSame(1365, $created->depositCents);
        $this->assertSame(FakePaymentGateway::checkoutUrlOf(FakePaymentGateway::lastSessionId()), $created->paymentUrl);
        $this->assertEquals($now->modify('+30 minutes'), $created->paymentExpiresAt);
        // Réservation et paiement enregistrés sous le verrou, session ouverte après, aucun e-mail de confirmation
        $this->assertSame(['lock:start', 'isSlotTaken', 'save', 'lock:end'], $this->journal);

        $payment = $this->payments->findByBookingId($created->id);
        $this->assertNotNull($payment);
        $this->assertTrue($payment->isPending());
        $this->assertSame(FakePaymentGateway::lastSessionId(), $payment->getCheckoutSessionId());
        $this->assertSame($created->paymentUrl, $payment->getCheckoutUrl(), 'URL de paiement enregistrée avec la session');
        $this->assertTrue($payment->isPayableAt($now->modify('+29 minutes')));
        $request = FakePaymentGateway::sessions()[FakePaymentGateway::lastSessionId()];
        $this->assertSame(1365, $request->amountCents);
        $this->assertSame('EUR', $request->currency);
        $this->assertStringContainsString('Acompte 30 %', $request->description);
    }

    public function testCheckoutLabelUsesTheConfiguredPercentage(): void
    {
        // 45,50 €/h × 1 h, acompte 40 % = 18,20 €
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 4550)]);
        $this->depositPercent = 40;

        $created = $this->handler()(self::command(now: new \DateTimeImmutable('2030-01-01 12:00:00', new \DateTimeZone('Europe/Paris'))));

        $this->assertSame(1820, $created->depositCents);
        $request = FakePaymentGateway::sessions()[FakePaymentGateway::lastSessionId()];
        $this->assertStringStartsWith('Acompte 40 % - ', $request->description);
    }

    public function testFreeServiceIsConfirmedWithoutPayment(): void
    {
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 0)]);

        $created = $this->handler()(self::command());

        $this->assertSame(BookingStatus::CONFIRMED, $created->status);
        $this->assertSame([], FakePaymentGateway::sessions());
        $this->assertSame(['lock:start', 'isSlotTaken', 'save', 'lock:end', 'notify'], $this->journal);
    }

    public function testGatewayFailureReleasesTheSlotAndIsReported(): void
    {
        $this->services = new InMemoryServiceRepository([ServiceFixture::service(hourlyPriceCents: 4550)]);
        FakePaymentGateway::failFromNowOn();

        try {
            $this->handler()(self::command());
            $this->fail('PaymentGatewayException attendue');
        } catch (PaymentGatewayException) {
        }

        $this->assertNotNull($this->lastSaved);
        $this->assertTrue($this->lastSaved->isCancelled(), 'réservation annulée : créneau libéré');
        $payment = $this->payments->findByBookingId($this->lastSaved->getId());
        $this->assertNotNull($payment);
        $this->assertTrue($payment->isExpired());
        $this->assertNotContains('notify', $this->journal);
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
            public function save(Booking $booking): void
            {
                if (null === $booking->getNumber()) {
                    // Numéro attribué par la base à la première insertion
                    (new \ReflectionProperty(Booking::class, 'number'))->setValue($booking, 42);
                    $this->test->log('save');
                }
                $this->test->lastSaved = $booking;
            }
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
            public function bookingCancelledAfterAccountDeletion(Booking $booking): void {}
            public function bookingPaymentExpired(Booking $booking): void {}
            public function latePaymentRefunded(Booking $booking): void {}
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

        // Horaires par défaut (09:00-22:00 tous les jours), aucune fermeture
        $openingHours = new class implements OpeningHoursRepositoryInterface {
            public function get(): WeeklyOpeningHours { return WeeklyOpeningHours::byDefault(); }
            public function save(WeeklyOpeningHours $openingHours): void {}
        };
        $closures = new class implements StudioClosureRepositoryInterface {
            public function save(StudioClosure $closure): void {}
            public function remove(StudioClosure $closure): void {}
            public function findById(Uuid $id): ?StudioClosure { return null; }
            public function findOverlapping(\DateTimeImmutable $start, \DateTimeImmutable $end): array { return []; }
            public function findAll(): array { return []; }
        };

        $this->services ??= new InMemoryServiceRepository([ServiceFixture::service()]);

        return new CreateBookingHandler(
            $repository,
            $notifier,
            new BookingSlotReservation($repository, $lock, $openingHours, $closures, new BookableSlotPolicy(), $this->payments),
            $this->services,
            new DepositPolicy($this->depositPercent, 30),
            $this->payments,
            new FakePaymentGateway(),
        );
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

    private static function command(string $service = 'recording', ?\DateTimeImmutable $now = null): CreateBookingCommand
    {
        return new CreateBookingCommand(
            UserId::fromInt(1),
            new \DateTimeImmutable('+1 day 10:00'),
            new \DateTimeImmutable('+1 day 11:00'),
            $service,
            $now,
        );
    }
}
