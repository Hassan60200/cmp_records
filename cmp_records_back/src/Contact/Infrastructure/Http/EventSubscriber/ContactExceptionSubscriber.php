<?php

namespace App\Contact\Infrastructure\Http\EventSubscriber;

use App\Contact\Domain\Exception\ContactMessageNotFoundException;
use App\Contact\Domain\Exception\InvalidContactMessageException;
use App\Contact\Infrastructure\Http\Controller\ContactController;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Traduit les exceptions du domaine Contact en réponses HTTP.
 */
final class ContactExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', 10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof InvalidContactMessageException => ContactController::badRequest($exception->getMessage()),
            $exception instanceof ContactMessageNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            default => null,
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }
}
