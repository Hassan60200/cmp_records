<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Enum\CancelledBy;
use App\Booking\Domain\Policy\DepositRefundPolicy;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Shared\Domain\ValueObject\UserId;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Remboursement de l'acompte : studio → toujours ; client → à 48 h ou plus du début, sinon conservé.
 */
final class DepositRefundPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{CancelledBy, string, bool}>
     */
    public static function cases(): iterable
    {
        // Séance le 10/06/2030 à 14:00 (heure de Paris) : limite le 08/06/2030 à 14:00
        yield 'client, une semaine avant' => [CancelledBy::CUSTOMER, '2030-06-03 14:00', true];
        yield 'client, exactement 48 h avant' => [CancelledBy::CUSTOMER, '2030-06-08 14:00', true];
        yield 'client, 47 h 59 avant' => [CancelledBy::CUSTOMER, '2030-06-08 14:01', false];
        yield 'client, le jour même' => [CancelledBy::CUSTOMER, '2030-06-10 09:00', false];
        yield 'client, séance passée' => [CancelledBy::CUSTOMER, '2030-06-11 09:00', false];
        yield 'studio, une semaine avant' => [CancelledBy::STUDIO, '2030-06-03 14:00', true];
        yield 'studio, une heure avant' => [CancelledBy::STUDIO, '2030-06-10 13:00', true];
        yield 'studio, séance passée' => [CancelledBy::STUDIO, '2030-06-11 09:00', true];
    }

    #[DataProvider('cases')]
    public function testRefundRules(CancelledBy $cancelledBy, string $now, bool $refund): void
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $start = new \DateTimeImmutable('2030-06-10 14:00', $paris);
        $booking = Booking::create(UserId::fromInt(1), TimeSlot::create($start, $start->modify('+1 hour')), ServiceFixture::service(hourlyPriceCents: 5000));

        $this->assertSame($refund, (new DepositRefundPolicy())->shouldRefund($booking, $cancelledBy, new \DateTimeImmutable($now, $paris)));
    }

    public function testComparisonUsesWallClockWhateverTheTimezoneOfNow(): void
    {
        // Séance stockée sans fuseau (relue dans le fuseau PHP par défaut) ; "maintenant" en heure de Paris
        $start = new \DateTimeImmutable('2030-06-10 14:00', new \DateTimeZone('UTC'));
        $booking = Booking::create(UserId::fromInt(1), TimeSlot::create($start, $start->modify('+1 hour')), ServiceFixture::service());

        $this->assertTrue((new DepositRefundPolicy())->shouldRefund(
            $booking,
            CancelledBy::CUSTOMER,
            new \DateTimeImmutable('2030-06-08 14:00', new \DateTimeZone('Europe/Paris')),
        ));
    }
}
