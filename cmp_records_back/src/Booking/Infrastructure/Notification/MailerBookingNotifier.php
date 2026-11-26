<?php

namespace App\Booking\Infrastructure\Notification;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Entity\Booking;
use App\User\Domain\Repository\UserRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/**
 * E-mail de confirmation de réservation (templates/emails/booking_confirmation.html.twig).
 * Le client est lu dans le contexte User (adaptateur d'Infrastructure : le domaine Booking n'en dépend pas).
 */
final class MailerBookingNotifier implements BookingNotifierInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly UserRepositoryInterface $users,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.email_from%')]
        private readonly string $emailFrom,
    ) {}

    public function bookingConfirmed(Booking $booking): void
    {
        try {
            $user = $this->users->findById($booking->getUserId());
            if (null === $user) {
                return;
            }

            $html = $this->twig->render('emails/booking_confirmation.html.twig', [
                'user' => $user,
                'booking' => [
                    'id' => $booking->getNumber(),
                    'service' => $booking->getService(),
                    'startAt' => $booking->getSlot()->getStartAt(),
                    'endAt' => $booking->getSlot()->getEndAt(),
                    'totalTime' => $booking->getTotalTime(),
                    'createdAt' => $booking->getCreatedAt(),
                ],
            ]);

            $this->mailer->send((new Email())
                ->from($this->emailFrom)
                ->to($user->getEmail())
                ->subject('Confirmation de votre réservation - Studio d\'enregistrement')
                ->html($html));
        } catch (\Throwable $e) {
            // La réservation est enregistrée : un e-mail qui ne part pas ne doit pas la faire échouer
            $this->logger->error('Failed to send booking confirmation email: {message}', [
                'message' => $e->getMessage(),
                'booking' => (string) $booking->getId(),
                'exception' => $e,
            ]);
        }
    }
}
