<?php

namespace App\Tests\Unit\Booking\Domain;

use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\ValueObject\HexColor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HexColorTest extends TestCase
{
    public function testValidColorIsKept(): void
    {
        $this->assertSame('#38BDF8', HexColor::fromString('#38BDF8')->toString());
    }

    #[DataProvider('caseVariants')]
    public function testCaseIsNormalizedToUppercase(string $input): void
    {
        $this->assertSame('#FB7185', HexColor::fromString($input)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function caseVariants(): iterable
    {
        yield 'minuscules' => ['#fb7185'];
        yield 'majuscules' => ['#FB7185'];
        yield 'casse mixte' => ['#Fb7185'];
    }

    public function testDefaultColorIsAValidColor(): void
    {
        $default = HexColor::default();

        $this->assertSame(HexColor::DEFAULT, $default->toString());
        $this->assertTrue(HexColor::fromString(HexColor::DEFAULT)->equals($default));
    }

    public function testEqualityIgnoresTheInputCase(): void
    {
        $this->assertTrue(HexColor::fromString('#abcdef')->equals(HexColor::fromString('#ABCDEF')));
        $this->assertFalse(HexColor::fromString('#ABCDEF')->equals(HexColor::fromString('#ABCDEE')));
    }

    #[DataProvider('invalidColors')]
    public function testInvalidFormatIsRejected(string $value): void
    {
        $this->expectException(InvalidServiceException::class);
        $this->expectExceptionMessage('La couleur doit être au format hexadécimal #RRGGBB');

        HexColor::fromString($value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidColors(): iterable
    {
        yield 'vide' => [''];
        yield 'sans dièse' => ['FB7185'];
        yield 'forme courte' => ['#FFF'];
        yield 'avec alpha' => ['#FB718580'];
        yield 'cinq chiffres' => ['#FB718'];
        yield 'sept chiffres' => ['#FB71855'];
        yield 'caractère non hexadécimal' => ['#FB71G5'];
        yield 'nom CSS' => ['red'];
        yield 'rgb()' => ['rgb(251, 113, 133)'];
        yield 'espace avant' => [' #FB7185'];
        yield 'espace après' => ['#FB7185 '];
        yield 'retour à la ligne final' => ["#FB7185\n"];
        yield 'double dièse' => ['##FB7185'];
    }
}
