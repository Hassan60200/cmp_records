<?php

namespace App\User\Domain\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\ValueObject\UserId;

/**
 * Le client a changé son mot de passe depuis son espace (mot de passe actuel vérifié).
 */
final class UserPasswordChanged implements DomainEvent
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
