<?php

namespace App\Booking\Infrastructure\Http\EventSubscriber;

use App\Booking\Application\Exception\BookingSlotLockUnavailableException;
use App\Booking\Domain\Exception\BookingNotFoundException;
use App\Booking\Domain\Exception\CustomerNotFoundException;
use App\Booking\Domain\Exception\InvalidBookingException;
use App\Booking\Domain\Exception\SlotAlreadyTakenException;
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
    public static function getSubscribedEvents(): array
    {
        // Avant le listener d'erreurs d'API Platform et celui de Symfony
        return [KernelEvents::EXCEPTION => ['onKernelException', 10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof SlotAlreadyTakenException => new JsonResponse(['message' => 'Ce créneau est déjà réservé.'], Response::HTTP_CONFLICT),
            $exception instanceof InvalidBookingException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof CustomerNotFoundException => new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof BookingSlotLockUnavailableException => new JsonResponse(
                ['message' => 'Trop de réservations en cours, veuillez réessayer dans quelques secondes.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Retry-After' => '2'],
            ),
            $exception instanceof BookingNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            default => null,
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }
}
