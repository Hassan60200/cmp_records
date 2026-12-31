<?php

namespace App\Booking\Infrastructure\Http\EventSubscriber;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Application\Exception\PaymentGatewayException;
use App\Booking\Domain\Exception\BookingAlreadyCancelledException;
use App\Booking\Domain\Exception\BookingCustomerNotFoundException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\BookingNotOwnedException;
use App\Booking\Domain\Exception\CancellationDeadlinePassedException;
use App\Booking\Domain\Exception\CustomerNotFoundException;
use App\Booking\Domain\Exception\InvalidAvailabilityPeriodException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\InvalidInternalNoteException;
use App\Booking\Domain\Exception\InvalidMoneyException;
use App\Booking\Domain\Exception\InvalidOpeningHoursException;
use App\Booking\Domain\Exception\InvalidPlanningPeriodException;
use App\Booking\Domain\Exception\InvalidServiceException;
use App\Booking\Domain\Exception\InvalidStudioClosureException;
use App\Booking\Domain\Exception\ServiceNotBookableException;
use App\Booking\Domain\Exception\ServiceNotFoundException;
use App\Booking\Domain\Exception\ServiceSlugAlreadyUsedException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
use App\Booking\Domain\Exception\SlotNotBookableException;
use App\Booking\Domain\Exception\StudioClosureNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Traduit les exceptions du domaine Booking en réponses HTTP (mêmes codes et payloads que l'ancienne API).
 */
final class BookingExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    public static function getSubscribedEvents(): array
    {
        // Avant le listener d'erreurs d'API Platform et celui de Symfony
        return [KernelEvents::EXCEPTION => ['onKernelException', 10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof PaymentGatewayException) {
            // Détail technique (réponse du prestataire) journalisé, jamais renvoyé au client
            $this->logger->error('Payment gateway error: {message}', ['message' => $exception->getMessage(), 'exception' => $exception]);
        }

        $response = match (true) {
            $exception instanceof SlotAlreadyTakenException => new JsonResponse(['message' => 'Ce créneau est déjà réservé.'], Response::HTTP_CONFLICT),
            // Horaires, fermetures et grille de 30 min : messages en français destinés à l'utilisateur
            $exception instanceof SlotNotBookableException,
            $exception instanceof InvalidOpeningHoursException,
            $exception instanceof InvalidStudioClosureException,
            $exception instanceof InvalidAvailabilityPeriodException,
            // Planning admin : période invalide, note interne trop longue
            $exception instanceof InvalidPlanningPeriodException,
            $exception instanceof InvalidInternalNoteException,
            // Services : réservation refusée (inconnu, désactivé, durée minimale) et saisie admin invalide
            $exception instanceof ServiceNotBookableException,
            $exception instanceof InvalidServiceException,
            $exception instanceof InvalidMoneyException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof ServiceNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof ServiceSlugAlreadyUsedException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_CONFLICT),
            $exception instanceof StudioClosureNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof InvalidBookingException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof BookingCustomerNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof CustomerNotFoundException => new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof BookingSlotLockUnavailableException => new JsonResponse(
                ['message' => 'Trop de réservations en cours, veuillez réessayer dans quelques secondes.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Retry-After' => '2'],
            ),
            $exception instanceof PaymentGatewayException => new JsonResponse(
                ['message' => 'Le paiement en ligne est momentanément indisponible. Aucune réservation ni annulation n\'a été enregistrée, veuillez réessayer dans quelques minutes.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Retry-After' => '60'],
            ),
            $exception instanceof BookingAlreadyCancelledException => new JsonResponse(['message' => 'Cette réservation est déjà annulée.'], Response::HTTP_CONFLICT),
            $exception instanceof CancellationDeadlinePassedException => new JsonResponse(
                ['message' => 'Une réservation ne peut plus être annulée à moins de 48 h du début de la séance. Contactez le studio.'],
                Response::HTTP_CONFLICT,
            ),
            $exception instanceof BookingNotOwnedException => new JsonResponse(['message' => 'Access denied.'], Response::HTTP_FORBIDDEN),
            $exception instanceof BookingNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            default => null,
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }
}
