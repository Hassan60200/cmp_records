<?php

namespace App\Booking\Infrastructure\Http\Controller;

use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentCommand;
use App\Booking\Application\Command\ConfirmDepositPayment\ConfirmDepositPaymentHandler;
use App\Booking\Application\Command\ConfirmDepositPayment\PaymentEventOutcome;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentCommand;
use App\Booking\Application\Command\ExpireDepositPayment\ExpireDepositPaymentHandler;
use App\Booking\Infrastructure\Clock\StudioClock;
use App\Booking\Infrastructure\Payment\Stripe\InvalidStripeWebhookException;
use App\Booking\Infrastructure\Payment\Stripe\StripeWebhookVerifier;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * POST /api/stripe/webhook : événements Stripe (public dans security.yaml ; authentifié par la signature
 * Stripe-Signature, vérifiée avec STRIPE_WEBHOOK_SECRET). Stripe n'envoie ni Origin ni cookie : l'anti-CSRF
 * (OriginCheckSubscriber) le laisse passer ; la route n'est pas limitée en débit.
 *
 * - checkout.session.completed (payment_status "paid") et checkout.session.async_payment_succeeded :
 *   acompte payé → réservation CONFIRMED + e-mail de confirmation (ConfirmDepositPaymentHandler) ;
 * - checkout.session.expired : réservation CANCELLED, créneau libéré, e-mail (ExpireDepositPaymentHandler) ;
 * - tout autre événement : ignoré (200).
 *
 * Signature absente ou invalide → 400 (sans effet). Idempotent : un événement livré plusieurs fois → 200 sans
 * effet (les transitions de statut du paiement font foi). Une erreur interne → 500 : Stripe renvoie l'événement.
 */
final class StripeWebhookController extends AbstractController
{
    #[Route('/api/stripe/webhook', name: 'api_stripe_webhook', methods: ['POST'])]
    public function __invoke(
        Request $request,
        StripeWebhookVerifier $verifier,
        ConfirmDepositPaymentHandler $confirmPayment,
        ExpireDepositPaymentHandler $expirePayment,
        StudioClock $clock,
        LoggerInterface $logger,
    ): JsonResponse {
        try {
            $event = $verifier->verify($request->getContent(), $request->headers->get('Stripe-Signature'));
        } catch (InvalidStripeWebhookException $e) {
            $logger->warning('Stripe webhook rejected: {message}', ['message' => $e->getMessage()]);

            return new JsonResponse(['message' => 'Signature du webhook invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $outcome = null;
        if (null !== $event->sessionId) {
            $outcome = match ($event->type) {
                'checkout.session.completed', 'checkout.session.async_payment_succeeded' => 'paid' === $event->paymentStatus
                    ? $confirmPayment(new ConfirmDepositPaymentCommand($event->paymentId, $event->sessionId, $event->paymentIntentId, $clock->now()))
                    // Moyen de paiement différé (non proposé : carte seulement) : attendre async_payment_succeeded
                    : null,
                'checkout.session.expired' => $expirePayment(new ExpireDepositPaymentCommand($event->paymentId, $event->sessionId, $clock->now())),
                default => null,
            };
        }

        $logger->info('Stripe webhook {type} ({event}): {outcome}.', [
            'type' => $event->type,
            'event' => $event->id,
            'outcome' => null === $outcome ? 'ignored' : $outcome->value,
        ]);
        if (PaymentEventOutcome::UNKNOWN_PAYMENT === $outcome) {
            $logger->warning('Stripe webhook {event}: no payment for checkout session {session}.', [
                'event' => $event->id,
                'session' => $event->sessionId,
            ]);
        }

        return new JsonResponse(['received' => true, 'outcome' => null === $outcome ? 'ignored' : $outcome->value]);
    }
}
