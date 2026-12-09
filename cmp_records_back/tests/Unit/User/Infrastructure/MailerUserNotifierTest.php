<?php

namespace App\Tests\Unit\User\Infrastructure;

use App\User\Domain\Entity\User;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Infrastructure\Notification\MailerUserNotifier;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Un e-mail de bienvenue qui ne part pas est journalisé, sans exception : l'inscription ne doit pas échouer.
 */
final class MailerUserNotifierTest extends TestCase
{
    public function testWelcomeEmailFailureIsLoggedWithoutThrowing(): void
    {
        $mailer = new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new TransportException('SMTP indisponible');
            }
        };
        $logger = new class extends AbstractLogger {
            /** @var list<array{string, string}> */
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = [(string) $level, (string) $message];
            }
        };

        $notifier = new MailerUserNotifier(
            $mailer,
            new Environment(new ArrayLoader(['emails/welcome.html.twig' => 'Bonjour {{ user.firstName }}'])),
            $logger,
            'no-reply@test.com',
            'http://front.test',
        );

        $notifier->userRegistered(self::user());

        $this->assertSame([['error', 'Failed to send welcome email: {message}']], $logger->records);
    }

    public function testInvitationFailureIsLoggedAndReported(): void
    {
        $mailer = new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new TransportException('SMTP indisponible');
            }
        };
        $logger = new class extends AbstractLogger {
            /** @var list<array{string, string, array<mixed>}> */
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = [(string) $level, (string) $message, $context];
            }
        };

        $notifier = new MailerUserNotifier(
            $mailer,
            new Environment(new ArrayLoader(['emails/user_invitation.html.twig' => '{{ invitationUrl }} {{ privacyUrl }}'])),
            $logger,
            'no-reply@test.com',
            'http://front.test',
        );

        $this->assertFalse($notifier->customerInvited(self::user(), 'jeton-secret', new \DateTimeImmutable('+7 days')));
        $this->assertCount(1, $logger->records);
        $this->assertSame(['error', 'Failed to send invitation email: {message}'], \array_slice($logger->records[0], 0, 2));
        $this->assertStringNotContainsString('jeton-secret', (string) json_encode($logger->records[0][2]['message']), 'jeton jamais journalisé');
    }

    private static function user(): User
    {
        return User::register(
            PersonName::create('Prénom', 'Nom'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash',
        );
    }
}
