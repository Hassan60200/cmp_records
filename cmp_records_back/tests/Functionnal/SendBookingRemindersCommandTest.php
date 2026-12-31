<?php

namespace App\Tests\Functionnal;

use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mime\Email;

/**
 * app:booking:send-reminders : rappel envoyé aux séances de demain (heure de Paris), une seule fois.
 */
final class SendBookingRemindersCommandTest extends ApiTestCase
{
    public function testRemindersAreSentOnceForTomorrowsBookings(): void
    {
        $customer = $this->createUser('client@test.com');
        $tomorrow = $this->createBooking($customer, 'tomorrow 10:00 Europe/Paris', 'tomorrow 12:00 Europe/Paris');
        $alreadyReminded = $this->createBooking($customer, 'tomorrow 14:00 Europe/Paris', 'tomorrow 15:00 Europe/Paris');
        $alreadyReminded->markReminderSent(new \DateTimeImmutable('-1 hour'));
        $this->repository()->save($alreadyReminded);
        $afterTomorrow = $this->createBooking($customer, '+2 days 10:00 Europe/Paris', '+2 days 11:00 Europe/Paris');

        $first = $this->runReminderCommand();

        $this->assertSame(Command::SUCCESS, $first->getStatusCode());
        $this->assertStringContainsString('1 rappel(s) envoyé(s)', $first->getDisplay());
        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertInstanceOf(Email::class, $email);
        $this->assertSame('client@test.com', $email->getTo()[0]->getAddress());
        $this->assertSame(
            sprintf('Rappel : votre séance de demain (réservation #%d) - Studio d\'enregistrement', $tomorrow->getNumber()),
            $email->getSubject(),
        );
        $this->assertEmailHtmlBodyContains($email, 'Enregistrement');
        $this->assertEmailHtmlBodyContains($email, $tomorrow->getSlot()->getStartAt()->format('d/m/Y à H:i'));

        $this->em->clear();
        $this->assertNotNull($this->reload($tomorrow)->getReminderSentAt());
        $this->assertNull($this->reload($afterTomorrow)->getReminderSentAt());

        // Second passage : rien de plus n'est envoyé
        $second = $this->runReminderCommand();

        $this->assertSame(Command::SUCCESS, $second->getStatusCode());
        $this->assertStringContainsString('0 rappel(s) envoyé(s)', $second->getDisplay());
        $this->assertEmailCount(1);
    }

    public function testCancelledBookingsAreNotReminded(): void
    {
        $customer = $this->createUser('client@test.com');
        $cancelled = $this->createBooking($customer, 'tomorrow 10:00 Europe/Paris', 'tomorrow 11:00 Europe/Paris');
        $cancelled->cancelByAdmin();
        $this->repository()->save($cancelled);

        $tester = $this->runReminderCommand();

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('0 rappel(s) envoyé(s)', $tester->getDisplay());
        $this->assertEmailCount(0);

        $this->em->clear();
        $this->assertNull($this->reload($cancelled)->getReminderSentAt());
    }

    public function testDryRunSendsNothing(): void
    {
        $customer = $this->createUser('client@test.com');
        $booking = $this->createBooking($customer, 'tomorrow 10:00 Europe/Paris', 'tomorrow 11:00 Europe/Paris');

        $tester = $this->runReminderCommand(['--dry-run' => true]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('1 rappel(s) à envoyer', $tester->getDisplay());
        $this->assertStringContainsString('#'.$booking->getNumber(), $tester->getDisplay());
        $this->assertEmailCount(0);

        $this->em->clear();
        $this->assertNull($this->reload($booking)->getReminderSentAt());
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runReminderCommand(array $options = []): CommandTester
    {
        $application = new Application(static::$kernel);
        $tester = new CommandTester($application->find('app:booking:send-reminders'));
        $tester->execute($options);

        return $tester;
    }

    private function repository(): BookingRepositoryInterface
    {
        return self::fromContainer(BookingRepositoryInterface::class);
    }

    private function reload(Booking $booking): Booking
    {
        $reloaded = $this->repository()->findById($booking->getId());
        $this->assertNotNull($reloaded);

        return $reloaded;
    }
}
