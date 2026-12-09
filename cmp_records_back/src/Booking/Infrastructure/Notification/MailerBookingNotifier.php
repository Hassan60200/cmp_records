<?php

namespace App\Booking\Infrastructure\Notification;

use App\Booking\Application\Port\BookingNotifierInterface;
use App\Booking\Domain\Entity\Booking;
use App\Booking\Domain\Policy\DepositPolicy;
use App\Booking\Domain\Repository\PaymentRepositoryInterface;
use App\Booking\Domain\Repository\ServiceRepositoryInterface;
use App\Booking\Domain\ValueObject\Money;
use App\User\Domain\Entity\User;
use App\User\Domain\Repository\UserRepositoryInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/**
 * E-mails de réservation envoyés au client :
 * - confirmation (templates/emails/booking_confirmation.html.twig) ;
 * - annulation par le studio (templates/emails/booking_cancellation.html.twig) ;
 * - confirmation d'une annulation demandée par le client (templates/emails/booking_cancellation_confirmation.html.twig),
 *   y compris l'annulation des séances à venir lors de la suppression de son compte (même template, variable accountDeleted) ;
 * - réservation annulée faute de paiement de l'acompte, ou paiement tardif remboursé
 *   (templates/emails/booking_payment_expired.html.twig, variable latePaymentRefunded) ;
 * - rappel de la veille (templates/emails/booking_reminder.html.twig) : ici un échec est remonté à l'appelant,
 *   qui retentera l'envoi au passage suivant.
 * Chaque template reçoit aussi "deposit" (acompte en ligne de la réservation, ou null) : montant, statut du paiement,
 * remboursé / conservé, solde restant : la confirmation et les annulations l'affichent.
 * Réservation saisie par le studio (origine admin) : variable "studioDeposit" = {amount, balance} (acompte à régler
 * au studio, même calcul que sur le site, et reste) ou null ; aucun lien de paiement. La note interne n'est jamais
 * transmise aux templates.
 * Le client est lu dans le contexte User (adaptateur d'Infrastructure : le domaine Booking n'en dépend pas).
 * Aucun e-mail n'est envoyé à un compte supprimé (adresse anonymisée).
 */
final class MailerBookingNotifier implements BookingNotifierInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly UserRepositoryInterface $users,
        private readonly ServiceRepositoryInterface $services,
        private readonly PaymentRepositoryInterface $payments,
        private readonly DepositPolicy $depositPolicy,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.email_from%')]
        private readonly string $emailFrom,
    ) {}

    public function bookingConfirmed(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_confirmation.html.twig',
            'Confirmation de votre réservation - Studio d\'enregistrement',
        );
    }

    public function bookingCancelled(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_cancellation.html.twig',
            sprintf('Annulation de votre réservation #%d - Studio d\'enregistrement', $booking->getNumber()),
        );
    }

    public function bookingCancellationConfirmed(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_cancellation_confirmation.html.twig',
            sprintf('Confirmation de l\'annulation de votre réservation #%d - Studio d\'enregistrement', $booking->getNumber()),
        );
    }

    public function bookingCancelledAfterAccountDeletion(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_cancellation_confirmation.html.twig',
            sprintf('Confirmation de l\'annulation de votre réservation #%d - Studio d\'enregistrement', $booking->getNumber()),
            ['accountDeleted' => true],
        );
    }

    public function bookingPaymentExpired(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_payment_expired.html.twig',
            sprintf('Réservation #%d annulée : acompte non réglé - Studio d\'enregistrement', $booking->getNumber()),
        );
    }

    public function latePaymentRefunded(Booking $booking): void
    {
        $this->send(
            $booking,
            'emails/booking_payment_expired.html.twig',
            sprintf('Remboursement de votre acompte (réservation #%d) - Studio d\'enregistrement', $booking->getNumber()),
            ['latePaymentRefunded' => true],
        );
    }

    public function bookingReminder(Booking $booking): void
    {
        $user = $this->users->findById($booking->getUserId())
            ?? throw new \RuntimeException(sprintf('Customer #%d of booking #%d not found.', $booking->getUserId()->toInt(), $booking->getNumber()));
        if ($user->isDeleted()) {
            // Ses séances à venir ont été annulées avec le compte : rien à rappeler, et plus d'adresse réelle
            return;
        }

        $this->doSend(
            $booking,
            $user,
            'emails/booking_reminder.html.twig',
            sprintf('Rappel : votre séance de demain (réservation #%d) - Studio d\'enregistrement', $booking->getNumber()),
        );
    }

    /**
     * @param array<string, mixed> $context
     */
    private function send(Booking $booking, string $template, string $subject, array $context = []): void
    {
        try {
            $user = $this->users->findById($booking->getUserId());
            if (null === $user || $user->isDeleted()) {
                return;
            }

            $this->doSend($booking, $user, $template, $subject, $context);
        } catch (\Throwable $e) {
            // La réservation est enregistrée / annulée : un e-mail qui ne part pas ne doit pas faire échouer l'opération
            $this->logger->error('Failed to send booking email ({template}): {message}', [
                'template' => $template,
                'message' => $e->getMessage(),
                'booking' => (string) $booking->getId(),
                'exception' => $e,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function doSend(Booking $booking, User $user, string $template, string $subject, array $context = []): void
    {
        $service = $this->services->findById($booking->getServiceId());
        $html = $this->twig->render($template, $context + [
            'user' => $user,
            'deposit' => $this->depositContext($booking),
            'studioDeposit' => $this->studioDepositContext($booking),
            'booking' => [
                'id' => $booking->getNumber(),
                'service' => $service?->getSlug()->toString(),
                'serviceLabel' => $service?->getName() ?? 'Séance au studio',
                // Prix figé (affichage "45,50 €") ; null si le service était sans tarif
                'price' => $booking->getPrice()?->format(),
                'startAt' => $booking->getSlot()->getStartAt(),
                'endAt' => $booking->getSlot()->getEndAt(),
                'totalTime' => $booking->getTotalTime(),
                'createdAt' => $booking->getCreatedAt(),
                'status' => $booking->getStatus()->value,
                'cancelledAt' => $booking->getCancelledAt(),
            ],
        ]);

        $this->mailer->send((new Email())
            ->from($this->emailFrom)
            ->to($user->getEmail())
            ->subject($subject)
            ->html($html));
    }

    /**
     * Acompte à régler au studio d'une réservation saisie par le studio (null sinon, ou si aucun acompte n'est dû).
     *
     * @return array{amount: string, balance: string}|null
     */
    private function studioDepositContext(Booking $booking): ?array
    {
        if (!$booking->isRecordedByStudio()) {
            return null;
        }
        $price = $booking->getPrice();
        $deposit = $this->depositPolicy->depositFor($price);
        if (null === $price || null === $deposit) {
            return null;
        }

        return [
            'amount' => $deposit->format(),
            'balance' => Money::fromCents(max(0, $price->cents() - $deposit->cents()))->format(),
        ];
    }

    /**
     * @return array{amount: string, status: string, paid: bool, refunded: bool, kept: bool, balance: ?string}|null
     */
    private function depositContext(Booking $booking): ?array
    {
        $payment = $this->payments->findByBookingId($booking->getId());
        if (null === $payment) {
            return null;
        }

        $price = $booking->getPrice();

        return [
            'amount' => $payment->getAmount()->format(),
            'status' => $payment->getStatus()->value,
            'paid' => $payment->isPaid() || $payment->isRefunded(),
            'refunded' => $payment->isRefunded(),
            // Acompte encaissé sur une réservation annulée et non remboursé : conservé par le studio
            'kept' => $payment->isPaid() && $booking->isCancelled(),
            // Reste à régler au studio (prix figé - acompte)
            'balance' => null === $price ? null : Money::fromCents(max(0, $price->cents() - $payment->getAmount()->cents()))->format(),
        ];
    }
}
