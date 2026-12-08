<?php

namespace App\User\Infrastructure\Notification;

use App\User\Application\Port\UserNotifierInterface;
use App\User\Domain\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

final class MailerUserNotifier implements UserNotifierInterface
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Environment $twig,
        private readonly LoggerInterface $logger,
        #[Autowire('%app.email_from%')]
        private readonly string $emailFrom,
        #[Autowire('%app.frontend_url%')]
        private readonly string $frontendUrl,
    ) {}

    public function userRegistered(User $user): void
    {
        try {
            $this->send($user, 'Bienvenue chez CMP Records', 'emails/welcome.html.twig', [
                'bookingUrl' => $this->frontendUrl.'/booking',
            ]);
        } catch (\Throwable $e) {
            // Le compte est créé : un e-mail de bienvenue qui ne part pas ne doit pas faire échouer l'inscription
            $this->logger->error('Failed to send welcome email: {message}', [
                'message' => $e->getMessage(),
                'user' => $user->getId()?->toInt(),
                'exception' => $e,
            ]);
        }
    }

    public function passwordResetRequested(User $user, string $resetToken): void
    {
        $this->send($user, 'Réinitialisation de votre mot de passe', 'emails/forgot_password.html.twig', [
            'resetToken' => $resetToken,
            'resetUrl' => $this->frontendUrl.'/reset-password?token='.$resetToken,
        ]);
    }

    public function passwordWasReset(User $user): void
    {
        $this->send($user, 'Votre mot de passe a été réinitialisé avec succès', 'emails/reset_password_success.html.twig');
    }

    public function passwordChanged(User $user): void
    {
        try {
            $this->send($user, 'Votre mot de passe a été modifié', 'emails/reset_password_success.html.twig', [
                'passwordChanged' => true,
            ]);
        } catch (\Throwable $e) {
            // Le mot de passe est déjà changé : un e-mail qui ne part pas ne doit pas faire échouer la requête
            $this->logger->error('Failed to send password changed email: {message}', [
                'message' => $e->getMessage(),
                'user' => $user->getId()?->toInt(),
                'exception' => $e,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    private function send(User $user, string $subject, string $template, array $context = []): void
    {
        $html = $this->twig->render($template, ['user' => $user] + $context);

        $this->mailer->send((new Email())
            ->from($this->emailFrom)
            ->to($user->getEmail())
            ->subject($subject)
            ->html($html));
    }
}
