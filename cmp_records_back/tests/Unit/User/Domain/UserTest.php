<?php

namespace App\Tests\Unit\User\Domain;

use App\User\Domain\Entity\User;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    public function testRegisterACustomer(): void
    {
        $user = self::register();

        $this->assertNull($user->getId(), 'id attribué à l\'enregistrement');
        $this->assertSame('client@test.com', $user->getEmail());
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $user->getRoles());
        $this->assertSame('hash', $user->getPasswordHash());
    }

    public function testRegistrationDateIsKept(): void
    {
        $registeredAt = new \DateTimeImmutable('2026-05-01 10:00:00');
        $user = User::register(
            PersonName::create('Jean', 'Dupont'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash',
            $registeredAt,
        );

        $this->assertSame($registeredAt, $user->getCreatedAt());
        $this->assertNotNull(self::register()->getCreatedAt(), 'par défaut : maintenant');
    }

    public function testPromoteToAdminIsIdempotent(): void
    {
        $user = self::register();
        $user->promoteToAdmin();
        $user->promoteToAdmin();

        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());
    }

    public function testEmailIsNormalizedAndValidated(): void
    {
        $this->assertSame('rappeur@studio.com', Email::fromString('  Rappeur@Studio.COM ')->toString());

        $this->expectException(InvalidUserDataException::class);
        Email::fromString('pas-un-email');
    }

    public function testPhoneNumberIsAtMostTenCharacters(): void
    {
        $this->assertSame('0611223344', PhoneNumber::fromString(' 0611223344 ')->toString());

        $this->expectException(InvalidUserDataException::class);
        PhoneNumber::fromString('06112233445');
    }

    public function testNamesMustNotBeBlank(): void
    {
        $this->expectException(InvalidUserDataException::class);

        PersonName::create('  ', 'Nom');
    }

    public function testChangeProfileOnlyTouchesGivenFields(): void
    {
        $user = self::register();

        $user->changeProfile(firstName: ' Nouveau ', cellPhone: PhoneNumber::fromString('0700000000'));

        $this->assertSame('Nouveau', $user->getFirstName());
        $this->assertSame('Nom', $user->getLastName());
        $this->assertSame('client@test.com', $user->getEmail());
        $this->assertSame('0700000000', $user->getCellPhone());
    }

    public function testPasswordResetWithAValidToken(): void
    {
        $user = self::register();
        $now = new \DateTimeImmutable('2030-01-01 10:00');
        $user->requestPasswordReset('jeton', $now);

        $this->assertTrue($user->isResetTokenValid('jeton', $now->modify('+59 minutes')));
        $this->assertFalse($user->isResetTokenValid('autre', $now));

        $user->resetPassword('jeton', 'nouveau-hash', $now->modify('+10 minutes'));

        $this->assertSame('nouveau-hash', $user->getPasswordHash());
        $this->assertNull($user->getResetTokenHash());
        $this->assertFalse($user->isResetTokenValid('jeton', $now), 'jeton à usage unique');
    }

    public function testOnlyTheHashOfTheResetTokenIsKept(): void
    {
        $user = self::register();
        $now = new \DateTimeImmutable('2030-01-01 10:00');
        $user->requestPasswordReset('jeton', $now);

        $this->assertSame(hash('sha256', 'jeton'), $user->getResetTokenHash());
        $this->assertFalse($user->isResetTokenValid(hash('sha256', 'jeton'), $now), 'l\'empreinte ne sert pas de jeton');
        $this->assertFalse($user->isResetTokenValid('', $now));
    }

    public function testExpiredResetTokenIsRefused(): void
    {
        $user = self::register();
        $now = new \DateTimeImmutable('2030-01-01 10:00');
        $user->requestPasswordReset('jeton', $now);

        $this->expectException(InvalidResetTokenException::class);

        $user->resetPassword('jeton', 'nouveau-hash', $now->modify('+61 minutes'));
    }

    private static function register(): User
    {
        return User::register(
            PersonName::create('Prénom', 'Nom'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash',
        );
    }
}
