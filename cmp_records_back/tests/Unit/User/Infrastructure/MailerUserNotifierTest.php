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
