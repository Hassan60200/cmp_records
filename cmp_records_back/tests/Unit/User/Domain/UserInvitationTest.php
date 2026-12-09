<?php

namespace App\Tests\Unit\User\Domain;

use App\User\Domain\Entity\User;
use App\User\Domain\Enum\UserOrigin;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\InvitationNotPendingException;
use App\User\Domain\Policy\InvitationPolicy;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use PHPUnit\Framework\TestCase;

/**
 * Compte client créé par le studio : rôle client forcé, pas de mot de passe, invitation (jeton, échéance, usage
 * unique), définition du mot de passe qui active le compte.
 */
final class UserInvitationTest extends TestCase
{
    private const NOW = '2026-12-09 10:00:00';

    public function testCreatedByAdminAsACustomerWithoutPassword(): void
    {
        $user = self::created();

        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $user->getRoles());
        $this->assertFalse($user->isAdmin());
        $this->assertSame(UserOrigin::ADMIN, $user->getOrigin());
        $this->assertEquals(new \DateTimeImmutable(self::NOW), $user->getCreatedAt());
        $this->assertNull($user->getPasswordHash());
        $this->assertFalse($user->hasPassword());
        $this->assertTrue($user->isInvitationPending());
        $this->assertNull($user->getInvitationExpiresAt(), 'aucun lien tant que l\'invitation n\'est pas émise');
        $this->assertSame('client@test.com', $user->getEmail());
        $this->assertSame('0612345678', $user->getCellPhone());
    }

    public function testRegisteredCustomerComesFromTheWebsite(): void
    {
        $user = User::register(PersonName::create('Jean', 'Dupont'), Email::fromString('client@test.com'), PhoneNumber::fromString('0600000000'), 'hash');

        $this->assertSame(UserOrigin::WEBSITE, $user->getOrigin());
        $this->assertTrue($user->hasPassword());
        $this->assertFalse($user->isInvitationPending());
    }

    public function testInvitationStoresTheTokenHashAndItsExpiry(): void
    {
        $user = self::created();
        $now = new \DateTimeImmutable(self::NOW);
        $expiresAt = (new InvitationPolicy(7))->expiresAt($now);

        $user->invite('jeton', $expiresAt, $now);

        $this->assertSame(hash('sha256', 'jeton'), $user->getResetTokenHash());
        $this->assertEquals(new \DateTimeImmutable('2026-12-16 10:00:00'), $user->getInvitationExpiresAt());
        $this->assertTrue($user->isResetTokenValid('jeton', $now->modify('+6 days 23 hours')));
        $this->assertFalse($user->isResetTokenValid('jeton', $now->modify('+7 days')), 'expiré à l\'échéance');
        $this->assertTrue($user->isInvitationPending(), 'en attente tant que le mot de passe n\'est pas défini');
    }

    public function testANewInvitationInvalidatesThePreviousOne(): void
    {
        $user = self::created();
        $now = new \DateTimeImmutable(self::NOW);
        $user->invite('ancien', $now->modify('+7 days'), $now);

        $user->invite('nouveau', $now->modify('+8 days'), $now->modify('+1 day'));

        $this->assertFalse($user->isResetTokenValid('ancien', $now->modify('+1 day')));
        $this->assertTrue($user->isResetTokenValid('nouveau', $now->modify('+1 day')));
    }

    public function testInvitationIsRefusedOnceThePasswordIsDefined(): void
    {
        $user = User::register(PersonName::create('Jean', 'Dupont'), Email::fromString('client@test.com'), PhoneNumber::fromString('0600000000'), 'hash');
        $now = new \DateTimeImmutable(self::NOW);

        $this->expectException(InvitationNotPendingException::class);
        $user->invite('jeton', $now->modify('+7 days'), $now);
    }

    public function testInvitationMustExpireInTheFuture(): void
    {
        $now = new \DateTimeImmutable(self::NOW);

        $this->expectException(InvalidUserDataException::class);
        self::created()->invite('jeton', $now, $now);
    }

    public function testDefiningThePasswordActivatesTheAccountAndConsumesTheToken(): void
    {
        $user = self::created();
        $now = new \DateTimeImmutable(self::NOW);
        $user->invite('jeton', $now->modify('+7 days'), $now);

        $user->resetPassword('jeton', 'hash-defini', $now->modify('+2 days'));

        $this->assertSame('hash-defini', $user->getPasswordHash());
        $this->assertFalse($user->isInvitationPending());
        $this->assertNull($user->getInvitationExpiresAt());
        $this->assertNull($user->getResetTokenHash(), 'usage unique');

        $this->expectException(InvitationNotPendingException::class);
        $user->invite('autre', $now->modify('+10 days'), $now->modify('+3 days'));
    }

    public function testAnExpiredInvitationCannotDefineThePassword(): void
    {
        $user = self::created();
        $now = new \DateTimeImmutable(self::NOW);
        $user->invite('jeton', $now->modify('+7 days'), $now);

        try {
            $user->resetPassword('jeton', 'hash-defini', $now->modify('+7 days +1 second'));
            $this->fail('jeton expiré accepté');
        } catch (InvalidResetTokenException) {
        }
        $this->assertNull($user->getPasswordHash());
        $this->assertTrue($user->isInvitationPending());
    }

    public function testForgottenPasswordReplacesThePendingInvitation(): void
    {
        $user = self::created();
        $now = new \DateTimeImmutable(self::NOW);
        $user->invite('invitation', $now->modify('+7 days'), $now);

        $user->requestPasswordReset('oubli', $now);

        $this->assertFalse($user->isResetTokenValid('invitation', $now));
        $this->assertEquals($now->modify('+1 hour'), $user->getInvitationExpiresAt());
        $user->resetPassword('oubli', 'hash-defini', $now->modify('+30 minutes'));
        $this->assertFalse($user->isInvitationPending());
    }

    public function testADeletedAccountCannotBeInvited(): void
    {
        $user = self::created();
        (new \ReflectionProperty(User::class, 'id'))->setValue($user, 7);
        $now = new \DateTimeImmutable(self::NOW);
        $user->deleteAccount($now);

        $this->assertFalse($user->isInvitationPending());
        $this->expectException(AccountDeletedException::class);
        $user->invite('jeton', $now->modify('+7 days'), $now);
    }

    public function testInvitationPolicyBounds(): void
    {
        $this->assertSame(1, (new InvitationPolicy(1))->ttlDays());
        $this->assertSame(30, (new InvitationPolicy(30))->ttlDays());
        foreach ([0, 31, -7] as $days) {
            try {
                new InvitationPolicy($days);
                $this->fail(sprintf('%d jours acceptés', $days));
            } catch (InvalidUserDataException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private static function created(): User
    {
        return User::createByAdmin(
            PersonName::create('Jean', 'Dupont'),
            Email::fromString('Client@Test.com'),
            PhoneNumber::fromString('06 12 34 56 78'),
            new \DateTimeImmutable(self::NOW),
        );
    }
}
