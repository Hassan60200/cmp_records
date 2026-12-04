<?php

namespace App\Tests\Unit\Contact\Infrastructure;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\Subject;
use App\Contact\Infrastructure\Notification\MailerContactNotifier;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Une notification qui ne part pas est journalisée, sans exception : le formulaire de contact ne doit pas échouer.
 */
final class MailerContactNotifierTest extends TestCase
{
    public function testNotificationFailureIsLoggedWithoutThrowing(): void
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

        $notifier = new MailerContactNotifier(
            $mailer,
            new Environment(new ArrayLoader(['emails/contact_message_received.html.twig' => '{{ message.message }}'])),
            $logger,
            'no-reply@test.com',
            'studio@test.com',
        );

        $notifier->contactMessageReceived(ContactMessage::receive(
            SenderName::fromString('John Doe'),
            SenderEmail::fromString('john@test.com'),
            null,
            Subject::fromString('booking'),
            MessageBody::fromString('Bonjour !'),
        ));

        $this->assertSame([['error', 'Failed to send contact message notification: {message}']], $logger->records);
    }
}
