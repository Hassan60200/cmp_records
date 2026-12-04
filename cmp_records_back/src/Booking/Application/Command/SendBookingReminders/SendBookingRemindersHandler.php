<?php

namespace App\Booking\Application\Command\SendBookingReminders;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Repository\BookingRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Rappel envoyé au client la veille de sa séance (une fois par réservation).
 *
 * - Fenêtre : réservations qui commencent demain (jour calendaire suivant $now, dans le fuseau de $now).
 * - Idempotence : seules les réservations sans rappel sont traitées ; le rappel est enregistré
 *   (Booking::markReminderSent) juste après l'envoi réussi, réservation par réservation. Relancer le cas
 *   d'usage le même jour n'envoie donc rien de plus.
 * - Échec d'un envoi : journalisé, la réservation n'est pas marquée (elle sera retentée au prochain passage
 *   s'il a lieu avant la séance) et les suivantes sont traitées normalement.
 */
final class SendBookingRemindersHandler
{
    public function __construct(
        private readonly BookingRepositoryInterface $repository,
        private readonly BookingNotifierInterface $notifier,
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(SendBookingRemindersCommand $command): BookingRemindersReport
    {
        $from = $command->now->modify('tomorrow');
        $to = $from->modify('+1 day');

        $bookings = $this->repository->findAwaitingReminder($from, $to);
        $numbers = array_map(static fn ($booking): int => (int) $booking->getNumber(), $bookings);

        if ($command->dryRun) {
            return new BookingRemindersReport($from, $to, \count($bookings), 0, 0, true, $numbers);
        }

        $sent = 0;
        $failed = 0;
        foreach ($bookings as $booking) {
            try {
                $this->notifier->bookingReminder($booking);
            } catch (\Throwable $e) {
                ++$failed;
                $this->logger->error('Failed to send booking reminder for booking #{number}: {message}', [
                    'number' => $booking->getNumber(),
                    'booking' => (string) $booking->getId(),
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);

                continue;
            }

            $booking->markReminderSent(new \DateTimeImmutable('now', $command->now->getTimezone()));
            $this->repository->save($booking);
            ++$sent;
        }

        return new BookingRemindersReport($from, $to, \count($bookings), $sent, $failed, false, $numbers);
    }
}
