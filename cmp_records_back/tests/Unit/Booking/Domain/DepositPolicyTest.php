<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidPaymentException;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Acompte en centimes : % du prix figé, arrondi au centime demi vers le haut, en entiers.
 */
final class DepositPolicyTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, ?int}>
     */
    public static function deposits(): iterable
    {
        yield '30 % de 45,50 €' => [30, 4550, 1365];
        yield '30 % de 100,00 €' => [30, 10000, 3000];
        // 16,67 € × 30 % = 500,1 centimes → 5,00 €
        yield 'arrondi inférieur' => [30, 1667, 500];
        // 50,05 € × 30 % = 1 501,5 centimes → 15,02 € (demi vers le haut)
        yield 'demi centime vers le haut' => [30, 5005, 1502];
        // 33,33 € × 30 % = 999,9 → 10,00 €
        yield 'arrondi supérieur' => [30, 3333, 1000];
        yield '100 % : prix entier' => [100, 4567, 4567];
        yield '1 %' => [1, 10050, 101];
        // Sous le minimum encaissable (0,50 €) : pas d'acompte
        yield '30 % de 1,60 € = 0,48 € : aucun acompte' => [30, 160, null];
        yield '30 % de 1,67 € = 0,50 € : minimum atteint' => [30, 167, 50];
        yield 'séance gratuite' => [30, 0, null];
    }

    #[DataProvider('deposits')]
    public function testDepositIsAPercentageOfTheFrozenPriceRoundedHalfUp(int $percent, int $priceCents, ?int $expected): void
    {
        $deposit = (new DepositPolicy($percent))->depositFor(Money::fromCents($priceCents));

        $this->assertSame($expected, $deposit?->cents());
    }

    public function testUnpricedServiceRequiresNoDeposit(): void
    {
        $this->assertNull((new DepositPolicy())->depositFor(null));
    }

    public function testDefaultsAre30PercentAnd30Minutes(): void
    {
        $policy = new DepositPolicy();

        $this->assertSame(30, $policy->percent());
        $this->assertSame(30, $policy->timeoutMinutes());
        $this->assertEquals(
            new \DateTimeImmutable('2030-01-01 10:30:00'),
            $policy->paymentDeadline(new \DateTimeImmutable('2030-01-01 10:00:00')),
        );
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function invalidSettings(): iterable
    {
        yield 'pourcentage nul' => [0, 30];
        yield 'pourcentage > 100' => [101, 30];
        yield 'délai < 30 min (minimum Stripe)' => [30, 29];
        yield 'délai > 24 h' => [30, 1441];
    }

    #[DataProvider('invalidSettings')]
    public function testInvalidSettingsAreRefused(int $percent, int $timeout): void
    {
        $this->expectException(InvalidPaymentException::class);

        new DepositPolicy($percent, $timeout);
    }
}
