<?php

namespace App\Tests\Unit\User\Domain;

use App\User\Domain\Entity\User;
use App\User\Domain\Event\UserAccountDeleted;
use App\User\Domain\Event\UserPasswordChanged;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\AdminAccountDeletionForbiddenException;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use PHPUnit\Framework\TestCase;

/**
 * Droits du client sur son compte : changement de mot de passe et suppression (anonymisation), avec leurs événements.
 */
final class UserAccountTest extends TestCase
{
    public function testChangePasswordReplacesTheHashAndCancelsAPendingReset(): void
    {
        $user = self::savedUser(42);
        $now = new \DateTimeImmutable('2030-06-01 10:00');
        $user->requestPasswordReset('jeton', $now);

        $user->changePassword('nouveau-hash', $now);

        $this->assertSame('nouveau-hash', $user->getPasswordHash());
        $this->assertNull($user->getResetTokenHash());
        $this->assertNull($user->getResetTokenExpireAt());
        $this->assertFalse($user->isResetTokenValid('jeton', $now), 'le lien de réinitialisation reçu ne sert plus');

        $events = $user->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(UserPasswordChanged::class, $events[0]);
        $this->assertSame(42, $events[0]->userId->toInt());
        $this->assertSame($now, $events[0]->occurredAt());
        $this->assertSame([], $user->releaseEvents(), 'événements remis une seule fois');
    }

    public function testDeleteAccountAnonymisesPersonalData(): void
    {
        $registeredAt = new \DateTimeImmutable('2026-01-15 09:00');
        $user = self::savedUser(42, $registeredAt);
        $user->requestPasswordReset('jeton', new \DateTimeImmutable('2030-06-01 09:00'));
        $now = new \DateTimeImmutable('2030-06-01 10:00');

        $user->deleteAccount($now);

        $this->assertTrue($user->isDeleted());
        $this->assertSame($now, $user->getDeletedAt());
        $this->assertSame('Compte', $user->getFirstName());
        $this->assertSame('supprimé', $user->getLastName());
        $this->assertSame('deleted-42@account.invalid', $user->getEmail());
        $this->assertSame('', $user->getCellPhone());
        $this->assertSame(User::UNUSABLE_PASSWORD_HASH, $user->getPasswordHash());
        $this->assertNull($user->getResetTokenHash());
        // Conservés pour l'historique et les statistiques
        $this->assertSame(42, $user->getId()?->toInt());
        $this->assertSame($registeredAt, $user->getCreatedAt());
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $user->getRoles());

        $events = $user->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(UserAccountDeleted::class, $events[0]);
        $this->assertSame(42, $events[0]->userId->toInt());
    }

    public function testTheAnonymisedEmailIsStillAValidAddress(): void
    {
        $user = self::savedUser(7);
        $user->deleteAccount(new \DateTimeImmutable());

        // Unique par compte (contrainte users.email) et accepté par le value object
        $this->assertSame($user->getEmail(), Email::fromString($user->getEmail())->toString());
    }

    public function testADeletedAccountCannotBeDeletedTwice(): void
    {
        $user = self::savedUser(42);
        $user->deleteAccount(new \DateTimeImmutable());

        $this->expectException(AccountDeletedException::class);

        $user->deleteAccount(new \DateTimeImmutable());
    }

    public function testADeletedAccountCanNoLongerChange(): void
    {
        $user = self::savedUser(42);
        $user->deleteAccount(new \DateTimeImmutable());
        $user->releaseEvents();

        foreach ([
            static fn () => $user->changePassword('hash', new \DateTimeImmutable()),
            static fn () => $user->changeProfile(firstName: 'Jean'),
            static fn () => $user->requestPasswordReset('jeton', new \DateTimeImmutable()),
        ] as $operation) {
            try {
                $operation();
                $this->fail('AccountDeletedException attendue');
            } catch (AccountDeletedException) {
            }
        }

        $this->assertSame('Compte', $user->getFirstName());
        $this->assertSame([], $user->releaseEvents());
    }

    public function testAnAdminAccountCannotBeDeletedFromTheCustomerArea(): void
    {
        $user = self::savedUser(1);
        $user->promoteToAdmin();

        try {
            $user->deleteAccount(new \DateTimeImmutable());
            $this->fail('AdminAccountDeletionForbiddenException attendue');
        } catch (AdminAccountDeletionForbiddenException) {
        }

        $this->assertFalse($user->isDeleted());
        $this->assertSame('client@test.com', $user->getEmail());
    }

    public function testAnUnsavedAccountCannotBeDeleted(): void
    {
        $user = User::register(PersonName::create('Jean', 'Dupont'), Email::fromString('client@test.com'), PhoneNumber::fromString('0600000000'), 'hash');

        $this->expectException(\LogicException::class);

        $user->deleteAccount(new \DateTimeImmutable());
    }

    /**
     * Compte tel qu'après enregistrement : l'id est attribué par la base (simulé par réflexion).
     */
    private static function savedUser(int $id, ?\DateTimeImmutable $registeredAt = null): User
    {
        $user = User::register(
            PersonName::create('Jean', 'Dupont'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash',
            $registeredAt,
        );
        (new \ReflectionProperty(User::class, 'id'))->setValue($user, $id);

        return $user;
    }
}
