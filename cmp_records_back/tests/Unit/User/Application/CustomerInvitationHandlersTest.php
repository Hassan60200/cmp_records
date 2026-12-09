<?php

namespace App\Tests\Unit\User\Application;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Application\Command\CreateCustomerByAdmin\CreateCustomerByAdminCommand;
use App\User\Application\Command\CreateCustomerByAdmin\CreateCustomerByAdminHandler;
use App\User\Application\Command\ResendInvitation\ResendInvitationCommand;
use App\User\Application\Command\ResendInvitation\ResendInvitationHandler;
use App\User\Application\Exception\InvitationNotSentException;
use App\User\Application\Port\UserNotifierInterface;
use App\User\Application\Service\CustomerInvitation;
use App\User\Domain\Entity\User;
use App\User\Domain\Enum\UserOrigin;
use App\User\Domain\Exception\EmailAlreadyRegisteredException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\InvitationNotPendingException;
use App\User\Domain\Exception\UserNotFoundException;
use App\User\Domain\Policy\InvitationPolicy;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Domain\ValueObject\ResetTokenHash;
use PHPUnit\Framework\TestCase;

/**
 * Création d'un client par le studio et renvoi de l'invitation : validation par les value objects de l'inscription,
 * unicité de l'e-mail (id existant), jeton émis et envoyé, échec d'e-mail toléré à la création, 503 au renvoi.
 */
final class CustomerInvitationHandlersTest extends TestCase
{
    private InMemoryInvitationUserRepository $users;
    private InvitationRecordingNotifier $notifier;

    protected function setUp(): void
    {
        $this->users = new InMemoryInvitationUserRepository();
        $this->notifier = new InvitationRecordingNotifier();
    }

    public function testCreatesACustomerAndSendsTheInvitation(): void
    {
        $result = $this->create()(new CreateCustomerByAdminCommand(' Jean ', 'Dupont', 'Jean@Test.com', '+33 6 12 34 56 78'));

        $user = $this->users->findById($result->userId);
        $this->assertNotNull($user);
        $this->assertTrue($result->invitationSent);
        $this->assertSame('Jean', $user->getFirstName());
        $this->assertSame('jean@test.com', $user->getEmail());
        $this->assertSame('0612345678', $user->getCellPhone());
        $this->assertSame(['ROLE_CUSTOMER', 'ROLE_USER'], $user->getRoles());
        $this->assertSame(UserOrigin::ADMIN, $user->getOrigin());
        $this->assertNull($user->getPasswordHash());

        $this->assertCount(1, $this->notifier->sent);
        [$to, $token, $expiresAt] = $this->notifier->sent[0];
        $this->assertSame('jean@test.com', $to);
        $this->assertSame(64, \strlen($token), '256 bits en hexadécimal');
        $this->assertSame(hash('sha256', $token), $user->getResetTokenHash(), 'seule l\'empreinte est conservée');
        $this->assertEquals($expiresAt, $user->getInvitationExpiresAt());
        $this->assertEqualsWithDelta((new \DateTimeImmutable('+7 days'))->getTimestamp(), $expiresAt->getTimestamp(), 5);
    }

    public function testInvalidDataUsesTheRegistrationRules(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->expectExceptionMessage('Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).');

        try {
            $this->create()(new CreateCustomerByAdminCommand('Jean', 'Dupont', 'jean@test.com', '+44 7911 123456'));
        } finally {
            $this->assertSame([], $this->users->all, 'aucun compte créé');
            $this->assertSame([], $this->notifier->sent);
        }
    }

    public function testAnEmailAlreadyUsedGivesTheExistingAccount(): void
    {
        $existing = $this->users->add(User::register(PersonName::create('A', 'B'), Email::fromString('pris@test.com'), PhoneNumber::fromString('0600000000'), 'hash'));

        try {
            $this->create()(new CreateCustomerByAdminCommand('Jean', 'Dupont', 'PRIS@test.com', '0612345678'));
            $this->fail('adresse déjà utilisée acceptée');
        } catch (EmailAlreadyRegisteredException $e) {
            $this->assertTrue($existing->getId()?->equals($e->existingUserId));
        }
        $this->assertCount(1, $this->users->all);
        $this->assertSame([], $this->notifier->sent);
    }

    public function testTheAccountIsCreatedEvenIfTheEmailFails(): void
    {
        $this->notifier->fails = true;

        $result = $this->create()(new CreateCustomerByAdminCommand('Jean', 'Dupont', 'jean@test.com', '0612345678'));

        $this->assertFalse($result->invitationSent);
        $this->assertTrue($this->users->findById($result->userId)?->isInvitationPending());
    }

    public function testResendIssuesANewTokenAndInvalidatesTheOldOne(): void
    {
        $result = $this->create()(new CreateCustomerByAdminCommand('Jean', 'Dupont', 'jean@test.com', '0612345678'));
        $oldToken = $this->notifier->sent[0][1];

        $this->resend()(new ResendInvitationCommand($result->userId));

        $user = $this->users->findById($result->userId);
        $this->assertNotNull($user);
        $newToken = $this->notifier->sent[1][1];
        $this->assertNotSame($oldToken, $newToken);
        $this->assertFalse($user->isResetTokenValid($oldToken, new \DateTimeImmutable()));
        $this->assertTrue($user->isResetTokenValid($newToken, new \DateTimeImmutable()));
    }

    public function testResendFailsWith503WhenTheEmailFails(): void
    {
        $result = $this->create()(new CreateCustomerByAdminCommand('Jean', 'Dupont', 'jean@test.com', '0612345678'));
        $this->notifier->fails = true;

        $this->expectException(InvitationNotSentException::class);
        $this->resend()(new ResendInvitationCommand($result->userId));
    }

    public function testResendIsRefusedOnceThePasswordIsDefined(): void
    {
        $user = $this->users->add(User::register(PersonName::create('A', 'B'), Email::fromString('client@test.com'), PhoneNumber::fromString('0600000000'), 'hash'));

        $this->expectException(InvitationNotPendingException::class);
        $this->resend()(new ResendInvitationCommand($user->getId() ?? throw new \LogicException()));
    }

    public function testResendForAnUnknownAccount(): void
    {
        $this->expectException(UserNotFoundException::class);
        $this->resend()(new ResendInvitationCommand(UserId::fromInt(999)));
    }

    private function create(): CreateCustomerByAdminHandler
    {
        return new CreateCustomerByAdminHandler($this->users, $this->invitation());
    }

    private function resend(): ResendInvitationHandler
    {
        return new ResendInvitationHandler($this->users, $this->invitation());
    }

    private function invitation(): CustomerInvitation
    {
        return new CustomerInvitation($this->users, $this->notifier, new InvitationPolicy(7));
    }
}

final class InvitationRecordingNotifier implements UserNotifierInterface
{
    /** @var list<array{string, string, \DateTimeImmutable}> */
    public array $sent = [];
    public bool $fails = false;

    public function userRegistered(User $user): void {}
    public function passwordResetRequested(User $user, string $resetToken): void {}
    public function passwordWasReset(User $user): void {}
    public function passwordChanged(User $user): void {}

    public function customerInvited(User $user, string $invitationToken, \DateTimeImmutable $expiresAt): bool
    {
        if ($this->fails) {
            return false;
        }
        $this->sent[] = [$user->getEmail(), $invitationToken, $expiresAt];

        return true;
    }
}

final class InMemoryInvitationUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    public array $all = [];
    private int $nextId = 1;

    public function add(User $user): User
    {
        $this->save($user);

        return $user;
    }

    public function save(User $user): void
    {
        if (null === $user->getId()) {
            (new \ReflectionProperty(User::class, 'id'))->setValue($user, $this->nextId++);
        }
        $this->all[$user->getId()->toInt()] = $user;
    }

    public function remove(User $user): void
    {
        unset($this->all[(int) $user->getId()?->toInt()]);
    }

    public function findById(UserId $id): ?User
    {
        return $this->all[$id->toInt()] ?? null;
    }

    public function findByEmail(Email $email): ?User
    {
        foreach ($this->all as $user) {
            if ($user->getEmail() === $email->toString()) {
                return $user;
            }
        }

        return null;
    }

    public function findByResetTokenHash(ResetTokenHash $hash): ?User
    {
        foreach ($this->all as $user) {
            if ($user->getResetTokenHash() === $hash->toString()) {
                return $user;
            }
        }

        return null;
    }

    public function findAll(): array
    {
        return array_values($this->all);
    }
}
