<?php

namespace App\Tests\Unit\Contact\Domain;

use App\Contact\Domain\Entity\ContactMessage;
use App\Contact\Domain\ValueObject\MessageBody;
use App\Contact\Domain\ValueObject\SenderEmail;
use App\Contact\Domain\ValueObject\SenderName;
use App\Contact\Domain\ValueObject\SenderPhone;
use App\Contact\Domain\ValueObject\Subject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\UuidV4;

final class ContactMessageTest extends TestCase
{
    public function testReceivedMessageIsUnreadWithItsValues(): void
    {
        $receivedAt = new \DateTimeImmutable('2030-01-01 10:00');
        $message = self::message(phone: SenderPhone::fromString('0612345678'), receivedAt: $receivedAt);

        $this->assertFalse($message->isRead());
        $this->assertInstanceOf(UuidV4::class, $message->getId());
        $this->assertSame('John Doe', $message->getName());
        $this->assertSame('john@test.com', $message->getEmail());
        $this->assertSame('0612345678', $message->getPhone());
        $this->assertSame('booking', $message->getSubject());
        $this->assertSame('Bonjour !', $message->getMessage());
        $this->assertSame($receivedAt, $message->getCreatedAt());
    }

    public function testPhoneIsOptionalAndDateDefaultsToNow(): void
    {
        $before = new \DateTimeImmutable();
        $message = self::message();

        $this->assertNull($message->getPhone());
        $this->assertGreaterThanOrEqual($before, $message->getCreatedAt());
    }

    public function testEachMessageHasItsOwnId(): void
    {
        $this->assertFalse(self::message()->getId()->equals(self::message()->getId()));
    }

    public function testMarkAsReadAndUnread(): void
    {
        $message = self::message();

        $message->markAsRead();
        $this->assertTrue($message->isRead());

        // Idempotent
        $message->markAsRead();
        $this->assertTrue($message->isRead());

        $message->markAsUnread();
        $this->assertFalse($message->isRead());

        $message->markAsUnread();
        $this->assertFalse($message->isRead());
    }

    private static function message(?SenderPhone $phone = null, ?\DateTimeImmutable $receivedAt = null): ContactMessage
    {
        return ContactMessage::receive(
            SenderName::fromString('John Doe'),
            SenderEmail::fromString('John@Test.com'),
            $phone,
            Subject::fromString('booking'),
            MessageBody::fromString('Bonjour !'),
            $receivedAt,
        );
    }
}
