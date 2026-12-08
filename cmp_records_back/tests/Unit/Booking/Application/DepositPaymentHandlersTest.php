<?php

namespace App\Tests\Unit\Booking\Application;

use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentCommand;
use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentHandler;
use App\Booking\Application\Command\ConfirmDepositPayment\PaymentEventOutcome;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentCommand;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentHandler;
use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsCommand;
use App\Booking\Application\Command\ExpireOverduePayments\ExpireOverduePaymentsHandler;
use App\Booking\Application\Command\ExpireOverduePayments\OverduePaymentsReport;
use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Application\Service\DepositOutcome;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Enum\BookingStatus;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Enum\PaymentStatus;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Support\Payment\FakePaymentGateway;
use App\Tests\Unit\Booking\DepositFixture;
use App\Tests\Unit\Booking\InMemoryBookingRepository;
use App\Tests\Unit\Booking\InMemoryPaymentRepository;
use App\Tests\Unit\Booking\RecordingBookingNotifier;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Webhook (paiement, expiration), filet de sécurité planifié et règlement de l'acompte à l'annulation.
 */
final class DepositPaymentHandlersTest extends TestCase
{
    private InMemoryBookingRepository $bookings;
    private InMemoryPaymentRepository $payments;
    private RecordingBookingNotifier $notifier;
    private Booking $booking;
    private Payment $payment;

    protected function setUp(): void
    {
        FakePaymentGateway::reset();
        $start = new \DateTimeImmutable('2030-06-10 14:00', new \DateTimeZone('Europe/Paris'));
        $this->booking = Booking::create(
            UserId::fromInt(1),
            TimeSlot::create($start, $start->modify('+1 hour')),
            ServiceFixture::service(hourlyPriceCents: 5000),
            new DepositPolicy(),
        );
        $this->payment = Payment::requestDeposit(
            $this->booking->getId(),
            (new DepositPolicy())->depositFor($this->booking->getPrice()) ?? throw new \LogicException(),
            self::at('2030-06-01 10:00'),
            self::at('2030-06-01 10:30'),
        );
        $this->payment->attachCheckoutSession('cs_1');
        $this->bookings = new InMemoryBookingRepository([$this->booking]);
        $this->payments = new InMemoryPaymentRepository([$this->payment]);
        $this->notifier = new RecordingBookingNotifier();
    }

    public function testPaidSessionConfirmsTheBookingAndSendsTheConfirmation(): void
    {
        $outcome = $this->confirm();

        $this->assertSame(PaymentEventOutcome::CONFIRMED, $outcome);
        $this->assertSame(BookingStatus::CONFIRMED, $this->booking->getStatus());
        $this->assertSame(PaymentStatus::PAID, $this->payment->getStatus());
        $this->assertSame('pi_1', $this->payment->getProviderPaymentId());
        $this->assertSame(['confirmed'], $this->notifier->calls);
    }

    public function testDuplicatePaidEventHasNoEffect(): void
    {
        $this->confirm();
        $saved = \count($this->payments->saved);

        $this->assertSame(PaymentEventOutcome::ALREADY_PROCESSED, $this->confirm());
        $this->assertSame(['confirmed'], $this->notifier->calls, 'un seul e-mail');
        $this->assertCount($saved, $this->payments->saved, 'rien de plus enregistré');
    }

    public function testPaymentIsFoundBySessionWhenTheReferenceIsMissing(): void
    {
        $outcome = (new ConfirmDepositPaymentHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->notifier))(
            new ConfirmDepositPaymentCommand(null, 'cs_1', 'pi_1', self::at('2030-06-01 10:10')),
        );

        $this->assertSame(PaymentEventOutcome::CONFIRMED, $outcome);
    }

    public function testUnknownSessionIsIgnored(): void
    {
        $outcome = (new ConfirmDepositPaymentHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->notifier))(
            new ConfirmDepositPaymentCommand(null, 'cs_other', 'pi_1', self::at('2030-06-01 10:10')),
        );

        $this->assertSame(PaymentEventOutcome::UNKNOWN_PAYMENT, $outcome);
        $this->assertSame([], $this->notifier->calls);
    }

    public function testExpiredSessionCancelsTheBooking(): void
    {
        $outcome = $this->expire();

        $this->assertSame(PaymentEventOutcome::EXPIRED, $outcome);
        $this->assertSame(BookingStatus::CANCELLED, $this->booking->getStatus());
        $this->assertSame(PaymentStatus::EXPIRED, $this->payment->getStatus());
        $this->assertSame(['paymentExpired'], $this->notifier->calls);

        $this->assertSame(PaymentEventOutcome::ALREADY_PROCESSED, $this->expire(), 'idempotent');
        $this->assertSame(['paymentExpired'], $this->notifier->calls);
    }

    public function testExpiredEventAfterPaymentHasNoEffect(): void
    {
        $this->confirm();

        $this->assertSame(PaymentEventOutcome::ALREADY_PROCESSED, $this->expire());
        $this->assertSame(BookingStatus::CONFIRMED, $this->booking->getStatus());
    }

    public function testLatePaymentOnACancelledBookingIsRefunded(): void
    {
        $this->expire();

        $outcome = $this->confirm();

        $this->assertSame(PaymentEventOutcome::LATE_PAYMENT_REFUNDED, $outcome);
        $this->assertSame(BookingStatus::CANCELLED, $this->booking->getStatus(), 'le créneau n\'est pas repris');
        $this->assertSame(PaymentStatus::REFUNDED, $this->payment->getStatus());
        $this->assertCount(1, FakePaymentGateway::refunds());
        $this->assertSame(1500, FakePaymentGateway::refunds()[0]->amountCents);
        $this->assertSame('pi_1', FakePaymentGateway::refunds()[0]->providerPaymentId);
        $this->assertSame(['paymentExpired', 'latePaymentRefunded'], $this->notifier->calls);
    }

    public function testLatePaymentRefundFailureIsRetriedByTheProvider(): void
    {
        $this->expire();
        FakePaymentGateway::failFromNowOn();

        try {
            $this->confirm();
            $this->fail('PaymentGatewayException attendue');
        } catch (PaymentGatewayException) {
        }

        FakePaymentGateway::failFromNowOn(false);
        $this->assertSame(PaymentEventOutcome::LATE_PAYMENT_REFUNDED, $this->confirm());
    }

    public function testOverduePaymentsAreExpiredAfterTheGracePeriod(): void
    {
        // Échéance 10:30 + 5 min de marge
        $report = $this->overdue('2030-06-01 10:34');
        $this->assertSame(0, $report->due);
        $this->assertSame(BookingStatus::PENDING, $this->booking->getStatus());

        $report = $this->overdue('2030-06-01 10:35');
        $this->assertSame(1, $report->due);
        $this->assertSame(1, $report->expired);
        $this->assertSame(['cs_1'], FakePaymentGateway::expiredSessions(), 'session fermée chez le prestataire');
        $this->assertSame(BookingStatus::CANCELLED, $this->booking->getStatus());
        $this->assertSame(['paymentExpired'], $this->notifier->calls);

        $this->assertSame(0, $this->overdue('2030-06-01 10:40')->due, 'rien à refaire');
    }

    public function testOverduePaidSessionWithoutWebhookConfirmsTheBooking(): void
    {
        FakePaymentGateway::markSessionCompleted('cs_1', 'pi_paid');

        $report = $this->overdue('2030-06-01 11:00');

        $this->assertSame(1, $report->paidMeanwhile);
        $this->assertSame(0, $report->expired);
        $this->assertSame(BookingStatus::CONFIRMED, $this->booking->getStatus(), 'payée : plus jamais bloquée en attente');
        $this->assertSame(PaymentStatus::PAID, $this->payment->getStatus());
        $this->assertSame('pi_paid', $this->payment->getProviderPaymentId(), 'nécessaire à un remboursement ultérieur');
        $this->assertSame([], FakePaymentGateway::expiredSessions(), 'session payée non fermée');
        $this->assertSame(['confirmed'], $this->notifier->calls);

        $this->assertSame(PaymentEventOutcome::ALREADY_PROCESSED, $this->confirm(), 'webhook arrivé ensuite : sans effet');
        $this->assertSame(['confirmed'], $this->notifier->calls, 'un seul e-mail');
        $this->assertSame(0, $this->overdue('2030-06-01 11:10')->due, 'rien à refaire');
    }

    public function testOverduePaidSessionOfACancelledBookingIsRefunded(): void
    {
        // Annulée pendant que le client payait : le paiement est resté en attente (VOIDED), le webhook s'est perdu
        $this->booking->cancelByAdmin(self::at('2030-06-01 10:20'));
        FakePaymentGateway::markSessionCompleted('cs_1', 'pi_paid');

        $report = $this->overdue('2030-06-01 11:00');

        $this->assertSame(1, $report->paidMeanwhile);
        $this->assertSame(BookingStatus::CANCELLED, $this->booking->getStatus(), 'créneau non repris');
        $this->assertSame(PaymentStatus::REFUNDED, $this->payment->getStatus());
        $this->assertCount(1, FakePaymentGateway::refunds());
        $this->assertSame('pi_paid', FakePaymentGateway::refunds()[0]->providerPaymentId);
        $this->assertSame(['latePaymentRefunded'], $this->notifier->calls);
    }

    public function testOverduePaymentIsKeptPendingWhenTheProviderIsDown(): void
    {
        FakePaymentGateway::failFromNowOn();

        $report = $this->overdue('2030-06-01 11:00');

        $this->assertSame(1, $report->failed);
        $this->assertSame(BookingStatus::PENDING, $this->booking->getStatus());
    }

    public function testOverdueDryRunChangesNothing(): void
    {
        $report = (new ExpireOverduePaymentsHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->expireHandler(), $this->confirmHandler(), new NullLogger()))(
            new ExpireOverduePaymentsCommand(self::at('2030-06-01 11:00'), true),
        );

        $this->assertTrue($report->dryRun);
        $this->assertSame(1, $report->due);
        $this->assertTrue($this->payment->isPending());
        $this->assertSame([], FakePaymentGateway::expiredSessions());
    }

    public function testCustomerCancellationMoreThan48HoursAheadRefundsTheDeposit(): void
    {
        $this->confirm();

        $outcome = DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::CUSTOMER, self::at('2030-06-08 14:00'));

        $this->assertSame(DepositOutcome::REFUNDED, $outcome);
        $this->assertSame(PaymentStatus::REFUNDED, $this->payment->getStatus());
        $this->assertCount(1, FakePaymentGateway::refunds());
    }

    public function testCustomerCancellationLessThan48HoursAheadKeepsTheDeposit(): void
    {
        $this->confirm();

        $outcome = DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::CUSTOMER, self::at('2030-06-08 14:01'));

        $this->assertSame(DepositOutcome::KEPT, $outcome);
        $this->assertSame(PaymentStatus::PAID, $this->payment->getStatus());
        $this->assertSame([], FakePaymentGateway::refunds());
    }

    public function testStudioCancellationAlwaysRefunds(): void
    {
        $this->confirm();

        $outcome = DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::STUDIO, self::at('2030-06-10 13:00'));

        $this->assertSame(DepositOutcome::REFUNDED, $outcome);
        $this->assertCount(1, FakePaymentGateway::refunds());
    }

    public function testRefundFailureIsReportedSoTheCancellationIsNotSaved(): void
    {
        $this->confirm();
        FakePaymentGateway::failFromNowOn();

        $this->expectException(PaymentGatewayException::class);

        try {
            DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::STUDIO, self::at('2030-06-05 10:00'));
        } finally {
            $this->assertSame(PaymentStatus::PAID, $this->payment->getStatus());
        }
    }

    public function testCancellingAPendingBookingClosesTheCheckoutSession(): void
    {
        $outcome = DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::STUDIO, self::at('2030-06-01 10:10'));

        $this->assertSame(DepositOutcome::VOIDED, $outcome);
        $this->assertSame(PaymentStatus::EXPIRED, $this->payment->getStatus());
        $this->assertSame(['cs_1'], FakePaymentGateway::expiredSessions());
        $this->assertSame([], FakePaymentGateway::refunds());
    }

    public function testCancellingAPendingBookingSurvivesAProviderOutage(): void
    {
        FakePaymentGateway::failFromNowOn();

        $outcome = DepositFixture::settlement($this->payments)->settle($this->booking, CancelledBy::STUDIO, self::at('2030-06-01 10:10'));

        $this->assertSame(DepositOutcome::VOIDED, $outcome);
        $this->assertSame(PaymentStatus::EXPIRED, $this->payment->getStatus());
    }

    public function testNoPaymentMeansNothingToSettle(): void
    {
        $this->assertSame(
            DepositOutcome::NONE,
            DepositFixture::noDeposit()->settle($this->booking, CancelledBy::STUDIO, self::at('2030-06-01 10:10')),
        );
    }

    private function confirm(): PaymentEventOutcome
    {
        return (new ConfirmDepositPaymentHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->notifier))(
            new ConfirmDepositPaymentCommand($this->payment->getId(), 'cs_1', 'pi_1', self::at('2030-06-01 10:10')),
        );
    }

    private function expire(): PaymentEventOutcome
    {
        return $this->expireHandler()(new ExpireDepositPaymentCommand($this->payment->getId(), 'cs_1', self::at('2030-06-01 10:30')));
    }

    private function confirmHandler(): ConfirmDepositPaymentHandler
    {
        return new ConfirmDepositPaymentHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->notifier);
    }

    private function expireHandler(): ExpireDepositPaymentHandler
    {
        return new ExpireDepositPaymentHandler($this->payments, $this->bookings, $this->notifier);
    }

    private function overdue(string $now): OverduePaymentsReport
    {
        return (new ExpireOverduePaymentsHandler($this->payments, $this->bookings, new FakePaymentGateway(), $this->expireHandler(), $this->confirmHandler(), new NullLogger()))(
            new ExpireOverduePaymentsCommand(self::at($now)),
        );
    }

    private static function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable($time, new \DateTimeZone('Europe/Paris'));
    }
}
