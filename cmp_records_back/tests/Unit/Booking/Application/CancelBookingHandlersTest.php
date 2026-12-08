<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\CancelBookingByAdmin\CancelBookingByAdminCommand;
use App\Booking\Application\Command\CancelBookingByAdmin\CancelBookingByAdminHandler;
use App\Booking\Application\Command\CancelBookingByCustomer\CancelBookingByCustomerCommand;
use App\Booking\Application\Command\CancelBookingByCustomer\CancelBookingByCustomerHandler;
use App\Booking\Application\Port\BookingNotifierInterface;
use App\Tests\Unit\Booking\DepositFixture;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\BookingNotOwnedException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Annulation client (propriétaire, 48 h, e-mail de confirmation) et annulation par le studio
 * (toujours possible, e-mail seulement si la séance n'a pas commencé). Jamais de suppression.
 */
final class CancelBookingHandlersTest extends TestCase
{
    private InMemoryCancelBookingRepository $repository;
    private RecordingCancelNotifier $notifier;

    protected function setUp(): void
    {
        $this->repository = new InMemoryCancelBookingRepository();
        $this->notifier = new RecordingCancelNotifier();
    }

    public function testCustomerCancelsOwnBookingAndReceivesAConfirmation(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');

        $this->customerHandler()(new CancelBookingByCustomerCommand($booking->getId(), UserId::fromInt(7), new \DateTimeImmutable('2030-06-01 10:00')));

        $this->assertTrue($booking->isCancelled());
        $this->assertSame([$booking], $this->repository->saved);
        $this->assertSame(['cancellationConfirmed'], $this->notifier->calls);
    }

    public function testCustomerCannotCancelSomeoneElsesBooking(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');

        try {
            $this->customerHandler()(new CancelBookingByCustomerCommand($booking->getId(), UserId::fromInt(8), new \DateTimeImmutable('2030-06-01 10:00')));
            $this->fail('BookingNotOwnedException attendue');
        } catch (BookingNotOwnedException) {
        }

        $this->assertFalse($booking->isCancelled());
        $this->assertSame([], $this->repository->saved);
        $this->assertSame([], $this->notifier->calls);
    }

    public function testCustomerLateCancellationIsRefusedWithoutSavingNorNotifying(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');

        try {
            $this->customerHandler()(new CancelBookingByCustomerCommand($booking->getId(), UserId::fromInt(7), new \DateTimeImmutable('2030-06-09 14:00')));
            $this->fail('CancellationDeadlinePassedException attendue');
        } catch (CancellationDeadlinePassedException) {
        }

        $this->assertSame([], $this->repository->saved);
        $this->assertSame([], $this->notifier->calls);
    }

    public function testUnknownBookingIsNotFound(): void
    {
        $this->expectException(BookingNotFoundException::class);

        $this->customerHandler()(new CancelBookingByCustomerCommand(Uuid::v4(), UserId::fromInt(7), new \DateTimeImmutable('2030-06-01 10:00')));
    }

    public function testAdminCancellationOfAnUpcomingSessionNotifiesTheCustomer(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');

        $this->adminHandler()(new CancelBookingByAdminCommand($booking->getId(), new \DateTimeImmutable('2030-06-10 12:00')));

        $this->assertTrue($booking->isCancelled());
        $this->assertSame([$booking], $this->repository->saved);
        $this->assertSame(['cancelled'], $this->notifier->calls);
    }

    public function testAdminCancellationOfAStartedSessionSendsNoEmail(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');

        $this->adminHandler()(new CancelBookingByAdminCommand($booking->getId(), new \DateTimeImmutable('2030-06-10 14:30')));

        $this->assertTrue($booking->isCancelled());
        $this->assertSame([$booking], $this->repository->saved);
        $this->assertSame([], $this->notifier->calls);
    }

    public function testAdminCannotCancelTwice(): void
    {
        $booking = $this->book(7, '2030-06-10 14:00');
        $this->adminHandler()(new CancelBookingByAdminCommand($booking->getId(), new \DateTimeImmutable('2030-06-01 10:00')));

        try {
            $this->adminHandler()(new CancelBookingByAdminCommand($booking->getId(), new \DateTimeImmutable('2030-06-01 11:00')));
            $this->fail('BookingAlreadyCancelledException attendue');
        } catch (BookingAlreadyCancelledException) {
        }

        $this->assertCount(1, $this->repository->saved);
        $this->assertSame(['cancelled'], $this->notifier->calls, 'pas de second e-mail');
    }

    private function customerHandler(): CancelBookingByCustomerHandler
    {
        return new CancelBookingByCustomerHandler($this->repository, $this->notifier, DepositFixture::noDeposit());
    }

    private function adminHandler(): CancelBookingByAdminHandler
    {
        return new CancelBookingByAdminHandler($this->repository, $this->notifier, DepositFixture::noDeposit());
    }


    private function book(int $userId, string $start): Booking
    {
        $startAt = new \DateTimeImmutable($start);
        $booking = Booking::create(UserId::fromInt($userId), TimeSlot::create($startAt, $startAt->modify('+1 hour')), ServiceFixture::service());
        $this->repository->bookings[] = $booking;

        return $booking;
    }
}

final class InMemoryCancelBookingRepository implements BookingRepositoryInterface
{
    /** @var list<Booking> */
    public array $bookings = [];
    /** @var list<Booking> */
    public array $saved = [];

    public function save(Booking $booking): void { $this->saved[] = $booking; }

    public function findById(Uuid $id): ?Booking
    {
        foreach ($this->bookings as $booking) {
            if ($booking->getId()->equals($id)) {
                return $booking;
            }
        }

        return null;
    }

    public function findByUser(UserId $userId): array { return []; }
    public function isSlotTaken(TimeSlot $slot): bool { return false; }
    public function findAwaitingReminder(\DateTimeImmutable $from, \DateTimeImmutable $to): array { return []; }
}

final class RecordingCancelNotifier implements BookingNotifierInterface
{
    /** @var list<string> */
    public array $calls = [];

    public function bookingConfirmed(Booking $booking): void { $this->calls[] = 'confirmed'; }
    public function bookingCancelled(Booking $booking): void { $this->calls[] = 'cancelled'; }
    public function bookingCancellationConfirmed(Booking $booking): void { $this->calls[] = 'cancellationConfirmed'; }
    public function bookingCancelledAfterAccountDeletion(Booking $booking): void { $this->calls[] = 'cancelledAfterAccountDeletion'; }
    public function bookingPaymentExpired(Booking $booking): void { $this->calls[] = 'paymentExpired'; }
    public function latePaymentRefunded(Booking $booking): void { $this->calls[] = 'latePaymentRefunded'; }
    public function bookingReminder(Booking $booking): void { $this->calls[] = 'reminder'; }
}
