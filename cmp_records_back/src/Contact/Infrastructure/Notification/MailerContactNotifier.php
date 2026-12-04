<?php

namespace App\Contact\Infrastructure\Notification;

use App\Contact\Application\Port\ContactNotifierInterface;
use App\Contact\Domain\Entity\ContactMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Twig\Environment;

/**
 * E-mail envoyé au studio (adresse APP_CONTACT_EMAIL) à chaque message de contact
 * (templates/emails/contact_message_received.html.twig). « Répondre » écrit directement à l'expéditeur.
 */
final class MailerContactNotifier implements ContactNotifierInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.email_from%')]
        private readonly string $emailFrom,
        #[Autowire('%app.contact_email%')]
        private readonly string $contactEmail,
    ) {}

    public function contactMessageReceived(ContactMessage $message): void
    {
        try {
            $html = $this->twig->render('emails/contact_message_received.html.twig', ['message' => $message]);

            $this->mailer->send((new Email())
                ->from($this->emailFrom)
                ->to($this->contactEmail)
                ->replyTo(new Address($message->getEmail(), $message->getName()))
                ->subject('Nouveau message de contact : '.$message->getSubject())
                ->html($html));
        } catch (\Throwable $e) {
            // Le message est enregistré (visible dans l'admin) : un e-mail qui ne part pas ne doit pas faire échouer le formulaire
            $this->logger->error('Failed to send contact message notification: {message}', [
                'message' => $e->getMessage(),
                'contact_message' => (string) $message->getId(),
                'exception' => $e,
            ]);
        }
    }
}
