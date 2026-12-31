<?php

namespace App\Tests\Unit\Booking\Infrastructure;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\ValueObject\TimeSlot;
use App\Booking\Infrastructure\Notification\MailerBookingNotifier;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Domain\ValueObject\ResetTokenHash;
use App\Tests\Unit\Booking\InMemoryPaymentRepository;
use App\Tests\Unit\Booking\InMemoryServiceRepository;
use App\Tests\Unit\Booking\ServiceFixture;
use PHPUnit\Framework\TestCase;
use App\Booking\Domain\Policy\DepositPolicy;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email as MimeEmail;
use Symfony\Component\Mime\RawMessage;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/**
 * Le rappel remonte ses échecs (pour être retenté), contrairement à la confirmation qui les journalise seulement.
 */
final class MailerBookingNotifierTest extends TestCase
{
    public function testReminderIsSentToTheCustomerInFrench(): void
    {
        $mailer = new class implements MailerInterface {
            /** @var list<RawMessage> */
            public array $sent = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                $this->sent[] = $message;
            }
        };

        $this->notifier($mailer, self::customer())->bookingReminder(self::booking());

        $this->assertCount(1, $mailer->sent);
        $email = $mailer->sent[0];
        $this->assertInstanceOf(MimeEmail::class, $email);
        $this->assertSame('client@test.com', $email->getTo()[0]->getAddress());
        $this->assertStringStartsWith('Rappel : votre séance de demain', (string) $email->getSubject());
        $this->assertStringContainsString('Bonjour Prénom, demain Enregistrement', (string) $email->getHtmlBody());
    }

    public function testReminderTransportFailureIsThrown(): void
    {
        $this->expectException(TransportException::class);

        $this->notifier(self::failingMailer(), self::customer())->bookingReminder(self::booking());
    }

    public function testReminderForAnUnknownCustomerIsThrown(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->notifier(self::failingMailer(), null)->bookingReminder(self::booking());
    }

    public function testConfirmationFailureIsStillSwallowed(): void
    {
        $this->notifier(self::failingMailer(), self::customer())->bookingConfirmed(self::booking());

        $this->addToAssertionCount(1);
    }

    public function testCancellationConfirmationFailureIsSwallowed(): void
    {
        $booking = self::booking();
        $booking->cancelByCustomer(new \DateTimeImmutable('-2 days'));

        $this->notifier(self::failingMailer(), self::customer())->bookingCancellationConfirmed($booking);

        $this->addToAssertionCount(1);
    }

    public function testNothingIsSentToADeletedAccount(): void
    {
        $customer = self::customer();
        (new \ReflectionProperty(User::class, 'id'))->setValue($customer, 1);
        $customer->deleteAccount(new \DateTimeImmutable());

        // Ni rappel (pas d'exception : rien à retenter), ni autre e-mail : l'adresse n'est plus réelle
        $this->notifier(self::failingMailer(), $customer)->bookingReminder(self::booking());
        $this->notifier(self::failingMailer(), $customer)->bookingCancelledAfterAccountDeletion(self::booking());

        $this->addToAssertionCount(1);
    }

    private function notifier(MailerInterface $mailer, ?User $customer): MailerBookingNotifier
    {
        $users = new class($customer) implements UserRepositoryInterface {
            public function __construct(private readonly ?User $customer) {}
            public function save(User $user): void {}
            public function remove(User $user): void {}
            public function findById(UserId $id): ?User { return $this->customer; }
            public function findByEmail(Email $email): ?User { return null; }
            public function findByResetTokenHash(ResetTokenHash $hash): ?User { return null; }
            public function findAll(): array { return []; }
        };

        $template = 'Bonjour {{ user.firstName }}, demain {{ booking.serviceLabel }}';

        return new MailerBookingNotifier(
            $mailer,
            new Environment(new ArrayLoader([
                'emails/booking_reminder.html.twig' => $template,
                'emails/booking_confirmation.html.twig' => $template,
                'emails/booking_cancellation_confirmation.html.twig' => $template,
            ])),
            $users,
            new InMemoryServiceRepository([self::service()]),
            new InMemoryPaymentRepository(),
            new DepositPolicy(),
            new NullLogger(),
            'no-reply@test.com',
        );
    }

    private static function failingMailer(): MailerInterface
    {
        return new class implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new TransportException('SMTP indisponible');
            }
        };
    }

    private static function customer(): User
    {
        return User::register(
            PersonName::create('Prénom', 'Nom'),
            Email::fromString('client@test.com'),
            PhoneNumber::fromString('0600000000'),
            'hash',
        );
    }

    private static ?\App\Booking\Domain\Entity\Service $service = null;

    private static function service(): \App\Booking\Domain\Entity\Service
    {
        return self::$service ??= ServiceFixture::service();
    }

    private static function booking(): Booking
    {
        return Booking::create(
            UserId::fromInt(1),
            TimeSlot::create(new \DateTimeImmutable('+1 day 10:00'), new \DateTimeImmutable('+1 day 11:00')),
            self::service(),
        );
    }
}
