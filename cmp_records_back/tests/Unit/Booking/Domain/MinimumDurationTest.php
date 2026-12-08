<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\ValueObject\MinimumDuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MinimumDurationTest extends TestCase
{
    public function testMultiplesOfThirtyMinutesAreAccepted(): void
    {
        $this->assertSame(30, MinimumDuration::ofMinutes(30)->minutes());
        $this->assertSame(90, MinimumDuration::ofMinutes(90)->minutes());
        $this->assertSame(1440, MinimumDuration::ofMinutes(1440)->minutes());
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidDurations(): iterable
    {
        yield 'zéro' => [0];
        yield 'négative' => [-30];
        yield 'moins de 30' => [15];
        yield 'pas un multiple de 30' => [45];
        yield 'plus de 24 h' => [1470];
    }

    #[DataProvider('invalidDurations')]
    public function testInvalidDurationsAreRefused(int $minutes): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage('La durée minimale doit être un multiple de 30 minutes, entre 30 minutes et 24 heures.');

        MinimumDuration::ofMinutes($minutes);
    }

    public function testAllowsDurationsFromTheMinimum(): void
    {
        $minimum = MinimumDuration::ofMinutes(60);

        $this->assertFalse($minimum->allows(30));
        $this->assertTrue($minimum->allows(60));
        $this->assertTrue($minimum->allows(90));
    }

    public function testLabel(): void
    {
        $this->assertSame('30 min', MinimumDuration::ofMinutes(30)->label());
        $this->assertSame('1 h', MinimumDuration::ofMinutes(60)->label());
        $this->assertSame('1 h 30', MinimumDuration::ofMinutes(90)->label());
    }
}
