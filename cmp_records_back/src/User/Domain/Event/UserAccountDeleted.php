<?php

namespace App\User\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\UserId;

/**
 * Le client a supprimé son compte : ses données personnelles sont effacées (compte anonymisé),
 * il ne peut plus se connecter. L'événement ne porte que l'id (aucune donnée personnelle).
 */
final class UserAccountDeleted implements DomainEvent
{
    public function __construct(
        public readonly UserId $userId,
        private readonly \DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): \DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
