<?php

namespace App\Booking\Infrastructure\Scheduler;

use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersCommand;
use App\Booking\Application\Command\SendBookingReminders\SendBookingRemindersHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Traite le message planifié dans le worker (messenger:consume scheduler_booking_reminders).
 */
#[AsMessageHandler]
final class SendBookingRemindersMessageHandler
{
    public function __construct(
        private readonly SendBookingRemindersHandler $sendReminders,
        private readonly StudioClock $clock,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(SendBookingRemindersMessage $message): void
    {
        $report = ($this->sendReminders)(new SendBookingRemindersCommand($this->clock->now()));

        $this->logger->info('Booking reminders for {day}: {sent} sent, {failed} failed.', [
            'day' => $report->from->format('Y-m-d'),
            'sent' => $report->sent,
            'failed' => $report->failed,
        ]);
    }
}
