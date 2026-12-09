<?php

namespace App\Tests\Unit\User\Application;

use App\Shared\Application\Port\DomainEventPublisherInterface;
use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\ChangePassword\ChangePasswordCommand;
use App\User\Application\Command\ChangePassword\ChangePasswordHandler;
use App\User\Application\Command\DeleteOwnAccount\DeleteOwnAccountCommand;
use App\User\Application\Command\DeleteOwnAccount\DeleteOwnAccountHandler;
use App\User\Application\Port\ContactMessagesInterface;
use App\User\Application\Port\CustomerBookingsInterface;
use App\User\Application\Port\PasswordHasherInterface;
use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Entity\User;
use App\User\Domain\Event\UserAccountDeleted;
use App\User\Domain\Event\UserPasswordChanged;
use App\User\Domain\Exception\AdminAccountDeletionForbiddenException;
use App\User\Domain\Exception\InvalidCurrentPasswordException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\PasswordUnchangedException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Domain\ValueObject\ResetTokenHash;
use PHPUnit\Framework\TestCase;

/**
 * ChangePassword et DeleteOwnAccount : vérification du mot de passe actuel, règles, ordre des étapes
 * (réservations annulées et messages effacés avant l'anonymisation), événements publiés après l'enregistrement.
 */
final class AccountRightsHandlersTest extends TestCase
{
    /** @var list<string> */
    public array $journal = [];
    private User $user;
    private UserRepositoryInterface $users;

    protected function setUp(): void
    {
        $this->user = User::register(
            PersonName::create('Jean', 'Dupont'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash:ancien',
        );
        (new \ReflectionProperty(User::class, 'id'))->setValue($this->user, 42);
        $this->users = new AccountRightsUserRepository($this, $this->user);
    }

    public function testChangePasswordWithTheCurrentPassword(): void
    {
        $this->user->requestPasswordReset('jeton', new \DateTimeImmutable());

        $this->changePassword()(new ChangePasswordCommand(UserId::fromInt(42), 'ancien', 'nouveau'));

        $this->assertSame('hash:nouveau', $this->user->getPasswordHash());
        $this->assertNull($this->user->getResetTokenHash());
        $this->assertSame(['save', 'event:'.UserPasswordChanged::class, 'notify:passwordChanged:client@test.com'], $this->journal);
    }

    public function testChangePasswordRefusesAWrongCurrentPassword(): void
    {
        $this->expectRefusal(InvalidCurrentPasswordException::class, fn () => $this->changePassword()(new ChangePasswordCommand(UserId::fromInt(42), 'faux', 'nouveau')));
    }

    public function testChangePasswordAppliesTheRegistrationRules(): void
    {
        $this->expectRefusal(InvalidUserDataException::class, fn () => $this->changePassword()(new ChangePasswordCommand(UserId::fromInt(42), 'ancien', '')));
    }

    public function testChangePasswordRefusesTheSamePassword(): void
    {
        $this->expectRefusal(PasswordUnchangedException::class, fn () => $this->changePassword()(new ChangePasswordCommand(UserId::fromInt(42), 'ancien', 'ancien')));
    }

    public function testDeleteAccountCancelsBookingsAndErasesMessagesBeforeAnonymising(): void
    {
        $this->deleteAccount()(new DeleteOwnAccountCommand(UserId::fromInt(42), 'ancien'));

        // Les e-mails d'annulation partent pendant l'étape « bookings » : l'adresse réelle est encore là
        $this->assertSame([
            'bookings:42:client@test.com',
            'contact:client@test.com',
            'save',
            'event:'.UserAccountDeleted::class,
        ], $this->journal);
        $this->assertTrue($this->user->isDeleted());
        $this->assertSame('deleted-42@account.invalid', $this->user->getEmail());
    }

    public function testDeleteAccountRefusesAWrongPassword(): void
    {
        $this->expectRefusal(InvalidCurrentPasswordException::class, fn () => $this->deleteAccount()(new DeleteOwnAccountCommand(UserId::fromInt(42), 'faux')));
        $this->assertFalse($this->user->isDeleted());
    }

    public function testAnAdminCannotDeleteTheirAccountHere(): void
    {
        $this->user->promoteToAdmin();

        $this->expectRefusal(AdminAccountDeletionForbiddenException::class, fn () => $this->deleteAccount()(new DeleteOwnAccountCommand(UserId::fromInt(42), 'ancien')));
    }

    public function log(string $entry): void
    {
        $this->journal[] = $entry;
    }

    public function currentEmail(): string
    {
        return $this->user->getEmail();
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    private function expectRefusal(string $exception, callable $operation): void
    {
        try {
            $operation();
            $this->fail($exception.' attendue');
        } catch (\Throwable $e) {
            $this->assertInstanceOf($exception, $e);
        }

        $this->assertSame([], $this->journal, 'rien d\'enregistré, rien d\'annulé, rien d\'envoyé');
    }

    private function changePassword(): ChangePasswordHandler
    {
        return new ChangePasswordHandler($this->users, new FakeAccountPasswordHasher(), $this->notifier(), $this->publisher());
    }

    private function deleteAccount(): DeleteOwnAccountHandler
    {
        $test = $this;

        $bookings = new class($test) implements CustomerBookingsInterface {
            public function __construct(private readonly AccountRightsHandlersTest $test) {}

            public function cancelUpcomingBookingsOfDeletedAccount(UserId $customerId): int
            {
                $this->test->log(sprintf('bookings:%d:%s', $customerId->toInt(), $this->test->currentEmail()));

                return 2;
            }
        };
        $contact = new class($test) implements ContactMessagesInterface {
            public function __construct(private readonly AccountRightsHandlersTest $test) {}

            public function eraseMessagesSentFrom(string $email): int
            {
                $this->test->log('contact:'.$email);

                return 1;
            }
        };

        return new DeleteOwnAccountHandler($this->users, new FakeAccountPasswordHasher(), $bookings, $contact, $this->publisher());
    }

    private function notifier(): UserNotifierInterface
    {
        return new class($this) implements UserNotifierInterface {
            public function __construct(private readonly AccountRightsHandlersTest $test) {}
            public function userRegistered(User $user): void {}
            public function passwordResetRequested(User $user, string $resetToken): void {}
            public function passwordWasReset(User $user): void {}
            public function customerInvited(User $user, string $invitationToken, \DateTimeImmutable $expiresAt): bool { return true; }

            public function passwordChanged(User $user): void
            {
                $this->test->log('notify:passwordChanged:'.$user->getEmail());
            }
        };
    }

    private function publisher(): DomainEventPublisherInterface
    {
        return new class($this) implements DomainEventPublisherInterface {
            public function __construct(private readonly AccountRightsHandlersTest $test) {}

            public function publish(DomainEvent ...$events): void
            {
                foreach ($events as $event) {
                    $this->test->log('event:'.$event::class);
                }
            }
        };
    }
}

/**
 * « Hachage » lisible : hash:<mot de passe>.
 */
final class FakeAccountPasswordHasher implements PasswordHasherInterface
{
    public function hash(string $plainPassword): string
    {
        return 'hash:'.$plainPassword;
    }

    public function verify(string $hash, string $plainPassword): bool
    {
        return '' !== $plainPassword && 'hash:'.$plainPassword === $hash;
    }
}

final class AccountRightsUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly AccountRightsHandlersTest $test,
        private readonly User $user,
    ) {}

    public function save(User $user): void { $this->test->log('save'); }
    public function remove(User $user): void {}
    public function findById(UserId $id): ?User { return 42 === $id->toInt() ? $this->user : null; }
    public function findByEmail(Email $email): ?User { return null; }
    public function findByResetTokenHash(ResetTokenHash $hash): ?User { return null; }
    public function findAll(): array { return [$this->user]; }
}
