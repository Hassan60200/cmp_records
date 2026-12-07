<?php

namespace App\User\Infrastructure\Event;

use App\User\Domain\Event\UserAccountDeleted;
use App\User\Domain\Event\UserPasswordChanged;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Journal de sécurité des comptes : trace les changements de mot de passe et les suppressions de compte
 * (id et date seulement, aucune donnée personnelle : la trace survit à l'anonymisation).
 */
final class AccountSecurityAuditListener
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    #[AsEventListener]
    public function onPasswordChanged(UserPasswordChanged $event): void
    {
        $this->logger->notice('User #{user} changed their password.', [
            'user' => $event->userId->toInt(),
            'occurredAt' => $event->occurredAt()->format(\DATE_ATOM),
        ]);
    }

    #[AsEventListener]
    public function onAccountDeleted(UserAccountDeleted $event): void
    {
        $this->logger->notice('User #{user} deleted their account (personal data anonymised).', [
            'user' => $event->userId->toInt(),
            'occurredAt' => $event->occurredAt()->format(\DATE_ATOM),
        ]);
    }
}
