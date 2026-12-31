<?php

namespace App\User\Infrastructure\Http\EventSubscriber;

use App\User\Application\Exception\InvitationNotSentException;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\AdminAccountDeletionForbiddenException;
use App\User\Domain\Exception\EmailAlreadyRegisteredException;
use App\User\Domain\Exception\EmailAlreadyUsedException;
use App\User\Domain\Exception\InvalidCurrentPasswordException;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Exception\InvitationNotPendingException;
use App\User\Domain\Exception\PasswordUnchangedException;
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
            $exception instanceof EmailAlreadyUsedException,
            $exception instanceof InvalidCurrentPasswordException,
            $exception instanceof PasswordUnchangedException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof InvalidResetTokenException => new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST),
            $exception instanceof UserNotFoundException,
            $exception instanceof AccountDeletedException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_NOT_FOUND),
            $exception instanceof AdminAccountDeletionForbiddenException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_FORBIDDEN),
            // Routes admin seulement (création d'un client) : l'id du compte existant peut être donné
            $exception instanceof EmailAlreadyRegisteredException => new JsonResponse(['message' => $exception->getMessage(), 'existingUserId' => $exception->existingUserId->toInt()], Response::HTTP_CONFLICT),
            $exception instanceof InvitationNotPendingException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_CONFLICT),
            $exception instanceof InvitationNotSentException => new JsonResponse(['message' => $exception->getMessage()], Response::HTTP_SERVICE_UNAVAILABLE, ['Retry-After' => '60']),
            default => null,
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }
}
