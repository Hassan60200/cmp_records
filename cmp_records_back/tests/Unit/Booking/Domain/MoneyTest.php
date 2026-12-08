<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidMoneyException;
use App\Booking\Domain\ValueObject\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testAmountIsKeptInCentsInEuro(): void
    {
        $money = Money::fromCents(4550);

        $this->assertSame(4550, $money->cents());
        $this->assertSame('EUR', $money->currency());
        $this->assertSame('45,50 €', $money->format());
    }

    public function testZeroIsAValidAmount(): void
    {
        $this->assertSame(0, Money::zero()->cents());
        $this->assertSame('0,00 €', Money::fromCents(0)->format());
    }

    public function testNegativeAmountIsRefused(): void
    {
        $this->expectException(InvalidMoneyException::class);

        Money::fromCents(-1);
    }

    public function testMoneyIsImmutable(): void
    {
        $a = Money::fromCents(1000);
        $sum = $a->add(Money::fromCents(250));

        $this->assertSame(1000, $a->cents());
        $this->assertSame(1250, $sum->cents());
        $this->assertTrue($sum->equals(Money::fromCents(1250)));
        $this->assertFalse($sum->equals($a));
    }

    public function testFormatGroupsThousands(): void
    {
        $this->assertSame('1 234,05 €', Money::fromCents(123405)->format());
    }

    /**
     * @return iterable<string, array{int, int, int}>
     */
    public static function prorations(): iterable
    {
        // prix horaire (centimes), durée (minutes), prix attendu (centimes)
        yield '30 min à 40 €/h' => [4000, 30, 2000];
        yield '90 min à 40 €/h' => [4000, 90, 6000];
        yield '60 min à 45,50 €/h' => [4550, 60, 4550];
        yield '30 min à 33,33 €/h : 1666,5 arrondi au-dessus' => [3333, 30, 1667];
        yield '90 min à 10,01 €/h : 1501,5 arrondi au-dessus' => [1001, 90, 1502];
        yield '90 min à 33,33 €/h : 4999,5 arrondi au-dessus' => [3333, 90, 5000];
        yield '30 min à 0,01 €/h : 0,5 centime arrondi au-dessus' => [1, 30, 1];
        yield '90 min à 0,01 €/h : 1,5 centime arrondi au-dessus' => [1, 90, 2];
        yield '120 min à 33,34 €/h' => [3334, 120, 6668];
        yield '150 min à 12,34 €/h : 3085 exact' => [1234, 150, 3085];
        yield '210 min à 25,99 €/h : 9096,5 arrondi au-dessus' => [2599, 210, 9097];
        yield '30 min gratuit' => [0, 30, 0];
    }

    #[DataProvider('prorations')]
    public function testProrateRoundsHalfUpToTheCent(int $hourlyCents, int $minutes, int $expectedCents): void
    {
        $this->assertSame($expectedCents, Money::fromCents($hourlyCents)->prorate($minutes)->cents());
    }

    public function testProrateDoesNotGoThroughFloats(): void
    {
        // 10 000 €/h pendant 24 h : 24 000 000 centimes, exact
        $this->assertSame(24_000_000, Money::fromCents(1_000_000)->prorate(24 * 60)->cents());
    }

    public function testNegativeDurationIsRefused(): void
    {
        $this->expectException(InvalidMoneyException::class);

        Money::fromCents(1000)->prorate(-30);
    }
}
