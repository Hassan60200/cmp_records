<?php

namespace App\Tests\Unit\Contact\Application;

use App\Contact\Application\Command\ChangeContactMessageReadStatus\ChangeContactMessageReadStatusCommand;
use App\Contact\Application\Command\ChangeContactMessageReadStatus\ChangeContactMessageReadStatusHandler;
use App\Contact\Application\Command\SendContactMessage\SendContactMessageCommand;
use App\Contact\Application\Command\SendContactMessage\SendContactMessageHandler;
use App\Contact\Application\Port\ContactNotifierInterface;
use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\Exception\ContactMessageNotFoundException;
use App\Contact\Domain\Exception\InvalidContactMessageException;
use App\Contact\Domain\Repository\ContactMessageRepositoryInterface;
use App\Contact\Domain\ValueObject\SenderEmail;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

/**
 * Le message est enregistré avant la notification ; un message invalide n'est ni enregistré ni notifié.
 */
final class SendContactMessageHandlerTest extends TestCase
{
    /** @var list<string> */
    private array $journal = [];
    /** @var array<string, ContactMessage> */
    private array $stored = [];

    public function testMessageIsSavedThenNotified(): void
    {
        $id = $this->sendHandler()(self::command());

        $this->assertSame(['save', 'notify'], $this->journal);
        $this->assertArrayHasKey($id->toRfc4122(), $this->stored);
        $this->assertNull($this->stored[$id->toRfc4122()]->getPhone());
    }

    public function testInvalidMessageIsNeitherSavedNorNotified(): void
    {
        try {
            $this->sendHandler()(new SendContactMessageCommand('John', 'pas-un-email', null, 'booking', 'Bonjour'));
            $this->fail('InvalidContactMessageException attendue');
        } catch (InvalidContactMessageException) {
        }

        $this->assertSame([], $this->journal);
    }

    public function testChangeReadStatus(): void
    {
        $id = $this->sendHandler()(self::command());
        $handler = new ChangeContactMessageReadStatusHandler($this->repository());

        $this->assertTrue($handler(new ChangeContactMessageReadStatusCommand($id->toRfc4122(), true))->read);
        $this->assertTrue($this->stored[$id->toRfc4122()]->isRead());

        $this->assertFalse($handler(new ChangeContactMessageReadStatusCommand($id->toRfc4122(), false))->read);
        $this->assertFalse($this->stored[$id->toRfc4122()]->isRead());
    }

    public function testUnknownOrMalformedIdIsNotFound(): void
    {
        $handler = new ChangeContactMessageReadStatusHandler($this->repository());

        $notFound = 0;
        foreach ([Uuid::v4()->toRfc4122(), 'pas-un-uuid', '42'] as $id) {
            try {
                $handler(new ChangeContactMessageReadStatusCommand($id, true));
                $this->fail('ContactMessageNotFoundException attendue pour '.$id);
            } catch (ContactMessageNotFoundException) {
                ++$notFound;
            }
        }

        $this->assertSame(3, $notFound);
    }

    private static function command(): SendContactMessageCommand
    {
        return new SendContactMessageCommand('John Doe', 'john@test.com', '', 'booking', 'Bonjour !');
    }

    private function sendHandler(): SendContactMessageHandler
    {
        $notifier = new class($this) implements ContactNotifierInterface {
            public function __construct(private readonly SendContactMessageHandlerTest $test) {}

            public function contactMessageReceived(ContactMessage $message): void
            {
                $this->test->log('notify');
            }
        };

        return new SendContactMessageHandler($this->repository(), $notifier);
    }

    private function repository(): ContactMessageRepositoryInterface
    {
        return new class($this) implements ContactMessageRepositoryInterface {
            public function __construct(private readonly SendContactMessageHandlerTest $test) {}

            public function save(ContactMessage $message): void
            {
                $this->test->log('save');
                $this->test->store($message);
            }

            public function findById(Uuid $id): ?ContactMessage
            {
                return $this->test->stored($id);
            }

            public function findAllNewestFirst(): array
            {
                return [];
            }

            public function findBySenderEmail(SenderEmail $email): array
            {
                return [];
            }

            public function remove(ContactMessage $message): void
            {
            }
        };
    }

    public function log(string $entry): void
    {
        $this->journal[] = $entry;
    }

    public function store(ContactMessage $message): void
    {
        $this->stored[$message->getId()->toRfc4122()] = $message;
    }

    public function stored(Uuid $id): ?ContactMessage
    {
        return $this->stored[$id->toRfc4122()] ?? null;
    }
}
