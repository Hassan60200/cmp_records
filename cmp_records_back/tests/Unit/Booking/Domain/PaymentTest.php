<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Payment;
use App\Booking\Domain\Enum\PaymentStatus;
use App\Booking\Domain\Exception\InvalidPaymentException;
use App\Booking\Domain\ValueObject\Money;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Transitions du paiement d'acompte : pending → paid → refunded, pending → expired, expired → paid (tardif).
 */
final class PaymentTest extends TestCase
{
    public function testDepositIsRequestedPending(): void
    {
        $payment = self::pending();

        $this->assertSame(PaymentStatus::PENDING, $payment->getStatus());
        $this->assertSame(1365, $payment->getAmount()->cents());
        $this->assertNull($payment->getCheckoutSessionId());
        $this->assertEquals(new \DateTimeImmutable('2030-01-01 10:30'), $payment->getExpiresAt());
    }

    public function testPaidThenRefunded(): void
    {
        $payment = self::pending();
        $payment->attachCheckoutSession('cs_1');

        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));
        $this->assertSame(PaymentStatus::PAID, $payment->getStatus());
        $this->assertSame('pi_1', $payment->getProviderPaymentId());
        $this->assertEquals(new \DateTimeImmutable('2030-01-01 10:10'), $payment->getPaidAt());

        $payment->markRefunded('re_1', new \DateTimeImmutable('2030-01-02 09:00'));
        $this->assertSame(PaymentStatus::REFUNDED, $payment->getStatus());
        $this->assertSame('re_1', $payment->getProviderRefundId());
        $this->assertEquals(new \DateTimeImmutable('2030-01-02 09:00'), $payment->getRefundedAt());
    }

    public function testPendingExpires(): void
    {
        $payment = self::pending();

        $payment->expire(new \DateTimeImmutable('2030-01-01 10:30'));

        $this->assertSame(PaymentStatus::EXPIRED, $payment->getStatus());
        $this->assertEquals(new \DateTimeImmutable('2030-01-01 10:30'), $payment->getExpiredAt());
    }

    public function testLatePaymentAfterExpirationIsRecordedAsPaid(): void
    {
        $payment = self::pending();
        $payment->expire(new \DateTimeImmutable('2030-01-01 10:30'));

        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:31'));

        $this->assertSame(PaymentStatus::PAID, $payment->getStatus());
    }

    public function testCannotBePaidTwice(): void
    {
        $payment = self::pending();
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));

        $this->expectException(InvalidPaymentException::class);
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:11'));
    }

    public function testCannotRefundAnUnpaidDeposit(): void
    {
        $this->expectException(InvalidPaymentException::class);

        self::pending()->markRefunded('re_1', new \DateTimeImmutable('2030-01-01 10:10'));
    }

    public function testCannotRefundTwice(): void
    {
        $payment = self::pending();
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));
        $payment->markRefunded('re_1', new \DateTimeImmutable('2030-01-01 11:00'));

        $this->expectException(InvalidPaymentException::class);
        $payment->markRefunded('re_2', new \DateTimeImmutable('2030-01-01 12:00'));
    }

    public function testPaidDepositCannotExpire(): void
    {
        $payment = self::pending();
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));

        $this->expectException(InvalidPaymentException::class);
        $payment->expire(new \DateTimeImmutable('2030-01-01 10:30'));
    }

    public function testRefundedDepositCannotBePaidAgain(): void
    {
        $payment = self::pending();
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));
        $payment->markRefunded('re_1', new \DateTimeImmutable('2030-01-01 11:00'));

        $this->expectException(InvalidPaymentException::class);
        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 12:00'));
    }

    public function testOnlyOneCheckoutSession(): void
    {
        $payment = self::pending();
        $payment->attachCheckoutSession('cs_1');
        $payment->attachCheckoutSession('cs_1');

        $this->expectException(InvalidPaymentException::class);
        $payment->attachCheckoutSession('cs_2');
    }

    public function testCheckoutUrlIsStoredWithTheSession(): void
    {
        $payment = self::pending();

        $payment->attachCheckoutSession('cs_1', 'https://checkout.stripe.com/c/pay/cs_test_fake_1');

        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_fake_1', $payment->getCheckoutUrl());
    }

    public function testLateAttachmentWithoutUrlKeepsTheKnownUrl(): void
    {
        $payment = self::pending();
        $payment->attachCheckoutSession('cs_1', 'https://checkout.stripe.com/c/pay/cs_test_fake_1');

        // Rattachement par le webhook, qui ne connaît que l'id de la session
        $payment->attachCheckoutSession('cs_1');

        $this->assertSame('https://checkout.stripe.com/c/pay/cs_test_fake_1', $payment->getCheckoutUrl());
    }

    public function testCheckoutUrlMustBeHttps(): void
    {
        $this->expectException(InvalidPaymentException::class);

        self::pending()->attachCheckoutSession('cs_1', 'http://checkout.example.test/pay');
    }

    public function testPayableOnlyWhilePendingBeforeTheDeadline(): void
    {
        $payment = self::pending();
        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:05')), 'session pas encore ouverte (pas d\'URL)');

        $payment->attachCheckoutSession('cs_1', 'https://checkout.stripe.com/c/pay/cs_test_fake_1');
        $this->assertTrue($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:29:59')));
        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:30')), 'échéance atteinte');
        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 11:00')));

        $payment->markPaid('pi_1', new \DateTimeImmutable('2030-01-01 10:10'));
        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:11')), 'déjà payé');
    }

    public function testExpiredPaymentIsNotPayable(): void
    {
        $payment = self::pending();
        $payment->attachCheckoutSession('cs_1', 'https://checkout.stripe.com/c/pay/cs_test_fake_1');
        $payment->expire(new \DateTimeImmutable('2030-01-01 10:15'));

        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:16')));
    }

    public function testPayabilityComparesStudioWallClockTimesWhateverTheTimezoneOfTheObjects(): void
    {
        // Échéance relue par Doctrine dans le fuseau PHP par défaut, heure courante en Europe/Paris : même heure murale
        $payment = Payment::requestDeposit(
            Uuid::v4(),
            Money::fromCents(1365),
            new \DateTimeImmutable('2030-01-01 10:00', new \DateTimeZone('UTC')),
            new \DateTimeImmutable('2030-01-01 10:30', new \DateTimeZone('UTC')),
        );
        $payment->attachCheckoutSession('cs_1', 'https://checkout.stripe.com/c/pay/cs_test_fake_1');

        $this->assertTrue($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:20', new \DateTimeZone('Europe/Paris'))));
        $this->assertFalse($payment->isPayableAt(new \DateTimeImmutable('2030-01-01 10:40', new \DateTimeZone('Europe/Paris'))));
    }

    public function testZeroDepositIsRefused(): void
    {
        $this->expectException(InvalidPaymentException::class);

        Payment::requestDeposit(Uuid::v4(), Money::zero(), new \DateTimeImmutable('2030-01-01 10:00'), new \DateTimeImmutable('2030-01-01 10:30'));
    }

    public function testDeadlineMustBeAfterCreation(): void
    {
        $this->expectException(InvalidPaymentException::class);

        Payment::requestDeposit(Uuid::v4(), Money::fromCents(1000), new \DateTimeImmutable('2030-01-01 10:00'), new \DateTimeImmutable('2030-01-01 10:00'));
    }

    private static function pending(): Payment
    {
        return Payment::requestDeposit(
            Uuid::v4(),
            Money::fromCents(1365),
            new \DateTimeImmutable('2030-01-01 10:00'),
            new \DateTimeImmutable('2030-01-01 10:30'),
        );
    }
}
