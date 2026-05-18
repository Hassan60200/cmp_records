<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\User;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Twig\Environment;

class EmailNotificationManager
{
    public function __construct(private readonly MailerInterface $mailer,
                                private ParameterBagInterface    $parameterBag,
                                private Environment              $twig,
    )
    {
    }

    public function successBooking(Booking $booking)
    {

        $user = $booking->getUser();
        $htmlContent = $this->twig->render('emails/booking_confirmation.html.twig', [
            'booking' => $booking,
            'user' => $user,
        ]);


        $email = (new Email())
            ->from($this->parameterBag->get('app.email_from'))
            ->to($user->getEmail())
            ->subject('Confirmation de votre réservation - Studio d\'enregistrement')
            ->html($htmlContent);

        $this->mailer->send($email);
    }

    public function forgotPassword(User $user, string $resetToken): void
    {
        $htmlContent = $this->twig->render('emails/forgot_password.html.twig', [
            'user' => $user,
            'resetToken' => $resetToken,
            'resetUrl' => $this->parameterBag->get('app.frontend_url') . '/reset-password?token=' . $resetToken,
        ]);

        $email = (new Email())
            ->from($this->parameterBag->get('app.email_from'))
            ->to($user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->html($htmlContent);

        $this->mailer->send($email);
    }


    public function successResetPassword(User $user): void
    {
        $htmlContent = $this->twig->render('emails/reset_password_success.html.twig', [
            'user' => $user,
        ]);

        $email = (new Email())
            ->from($this->parameterBag->get('app.email_from'))
            ->to($user->getEmail())
            ->subject('Votre mot de passe a été réinitialisé avec succès')
            ->html($htmlContent);

        $this->mailer->send($email);
    }
}
