<?php

namespace App\User\Infrastructure\Http\EventSubscriber;

use App\User\Domain\Exception\EmailAlreadyUsedException;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\UserNotFoundException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Traduit les exceptions du domaine User en réponses HTTP (mêmes codes et clés que l'ancienne API).
 */
final class UserExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', 10]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof InvalidUserDataException,
            $exception instanceof EmailAlreadyUsedException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof InvalidResetTokenException => new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof UserNotFoundException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            default => null,
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }
}
