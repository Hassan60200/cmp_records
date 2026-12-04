<?php

namespace App\Tests\Unit\Contact\Domain;

use App\Contact\Domain\Exception\InvalidContactMessageException;
use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\SenderPhone;
use App\Contact\Domain\ValueObject\Subject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ContactValueObjectsTest extends TestCase
{
    public function testValuesAreTrimmed(): void
    {
        $this->assertSame('John Doe', SenderName::fromString('  John Doe ')->toString());
        $this->assertSame('booking', Subject::fromString(' booking ')->toString());
        $this->assertSame("Bonjour,\nune question.", MessageBody::fromString("\n Bonjour,\nune question. \n")->toString());
        $this->assertSame('06 12 34 56 78', SenderPhone::fromString(' 06 12 34 56 78 ')->toString());
    }

    public function testEmailIsNormalized(): void
    {
        $this->assertSame('john.doe@test.com', SenderEmail::fromString('  John.Doe@Test.COM ')->toString());
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function invalidValues(): iterable
    {
        yield 'nom vide' => [static fn () => SenderName::fromString('   ')];
        yield 'nom trop long' => [static fn () => SenderName::fromString(str_repeat('a', SenderName::MAX_LENGTH + 1))];
        yield 'nom sur plusieurs lignes' => [static fn () => SenderName::fromString("John\nDoe")];
        yield 'e-mail vide' => [static fn () => SenderEmail::fromString(' ')];
        yield 'e-mail invalide' => [static fn () => SenderEmail::fromString('pas-un-email')];
        yield 'e-mail trop long' => [static fn () => SenderEmail::fromString(str_repeat('a', 64).'@'.str_repeat('b', 120).'.com')];
        yield 'sujet vide' => [static fn () => Subject::fromString('')];
        yield 'sujet trop long' => [static fn () => Subject::fromString(str_repeat('s', Subject::MAX_LENGTH + 1))];
        yield 'sujet avec retour à la ligne (injection d\'en-tête)' => [static fn () => Subject::fromString("Bonjour\r\nBcc: x@y.z")];
        yield 'message vide' => [static fn () => MessageBody::fromString(" \n ")];
        yield 'message trop long' => [static fn () => MessageBody::fromString(str_repeat('m', MessageBody::MAX_LENGTH + 1))];
        yield 'téléphone avec lettres' => [static fn () => SenderPhone::fromString('06abc12345')];
        yield 'téléphone trop court' => [static fn () => SenderPhone::fromString('123')];
        yield 'téléphone trop long' => [static fn () => SenderPhone::fromString(str_repeat('1', SenderPhone::MAX_LENGTH + 1))];
    }

    #[DataProvider('invalidValues')]
    public function testInvalidValuesAreRefused(callable $create): void
    {
        $this->expectException(InvalidContactMessageException::class);

        $create();
    }

    public function testMaxLengthsAreAccepted(): void
    {
        $this->assertSame(SenderName::MAX_LENGTH, mb_strlen(SenderName::fromString(str_repeat('é', SenderName::MAX_LENGTH))->toString()));
        $this->assertSame(Subject::MAX_LENGTH, mb_strlen(Subject::fromString(str_repeat('é', Subject::MAX_LENGTH))->toString()));
        $this->assertSame(MessageBody::MAX_LENGTH, mb_strlen(MessageBody::fromString(str_repeat('é', MessageBody::MAX_LENGTH))->toString()));
        $this->assertSame(SenderPhone::MAX_LENGTH, \strlen(SenderPhone::fromString('+'.str_repeat('1', SenderPhone::MAX_LENGTH - 1))->toString()));
    }

    public function testPhoneIsOptional(): void
    {
        $this->assertNull(SenderPhone::fromNullable(null));
        $this->assertNull(SenderPhone::fromNullable('  '));
        $this->assertSame('+33 6 12 34 56 78', SenderPhone::fromNullable('+33 6 12 34 56 78')?->toString());
    }
}
