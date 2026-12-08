<?php

namespace App\Tests\Unit\User\Domain;

use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\ValueObject\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNumberTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function acceptedNumbers(): iterable
    {
        yield 'forme normalisée' => ['0612345678', '0612345678'];
        yield 'espaces' => ['06 12 34 56 78', '0612345678'];
        yield 'points' => ['06.12.34.56.78', '0612345678'];
        yield 'tirets' => ['06-12-34-56-78', '0612345678'];
        yield 'espaces autour' => ['  0612345678  ', '0612345678'];
        yield 'séparateurs mélangés' => ['06 12.34-56 78', '0612345678'];
        yield 'espace insécable' => ["06\u{00A0}12\u{00A0}34\u{00A0}56\u{00A0}78", '0612345678'];
        yield '+33 collé' => ['+33612345678', '0612345678'];
        yield '+33 avec espaces' => ['+33 6 12 34 56 78', '0612345678'];
        yield '+33 avec points' => ['+33.6.12.34.56.78', '0612345678'];
        yield '0033 collé' => ['0033612345678', '0612345678'];
        yield '0033 avec espaces' => ['0033 6 12 34 56 78', '0612345678'];
        yield 'portable en 07' => ['07 00 00 00 00', '0700000000'];
        yield 'fixe' => ['01 23 45 67 89', '0123456789'];
        yield 'fixe en +33' => ['+33 1 23 45 67 89', '0123456789'];
        yield 'numéro non géographique' => ['09.87.65.43.21', '0987654321'];
    }

    #[DataProvider('acceptedNumbers')]
    public function testAcceptedFormatsAreNormalized(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::fromString($input)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function rejectedNumbers(): iterable
    {
        yield 'sans le 0 initial' => ['612345678'];
        yield '11 chiffres' => ['06123456789'];
        yield '9 chiffres' => ['061234567'];
        yield '+33 trop court' => ['+3361234567'];
        yield '+33 trop long' => ['+336123456789'];
        yield '+33 suivi du 0' => ['+33 06 12 34 56 78'];
        yield 'commence par 1' => ['16 12 34 56 78'];
        yield 'lettre' => ['06 12 34 56 7a'];
        yield 'vide' => [''];
        yield 'espaces seulement' => ['   '];
        yield 'séparateurs seulement' => [' . - '];
        yield 'indicatif étranger' => ['+44 7911 123456'];
        yield 'indicatif 0044' => ['0044 7911 123456'];
        yield 'parenthèses' => ['(06) 12 34 56 78'];
        yield 'slash' => ['06/12/34/56/78'];
        yield '+ isolé' => ['+0612345678'];
        yield 'chiffres non ASCII' => ["\u{0660}\u{0666}12345678"];
        yield 'UTF-8 invalide' => ["06\xFF12345678"];
    }

    #[DataProvider('rejectedNumbers')]
    public function testInvalidFormatsAreRejected(string $input): void
    {
        $this->expectException(InvalidUserDataException::class);

        PhoneNumber::fromString($input);
    }

    public function testInvalidFormatMessageIsExplicit(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->expectExceptionMessage('Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).');

        PhoneNumber::fromString('612345678');
    }

    public function testBlankNumberHasItsOwnMessage(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->expectExceptionMessage('Le numéro de téléphone est obligatoire.');

        PhoneNumber::fromString('  ');
    }
}
