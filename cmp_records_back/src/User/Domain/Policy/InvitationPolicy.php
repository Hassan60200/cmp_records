<?php

namespace App\User\Domain\Policy;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Durée de validité du lien d'invitation envoyé à un client dont le compte a été créé par le studio
 * (USER_INVITATION_TTL_DAYS, de 1 à 30 jours, 7 par défaut). Le lien de mot de passe oublié reste valable 1 h.
 */
final class InvitationPolicy
{
    public const MIN_DAYS = 1;
    public const MAX_DAYS = 30;

    public function __construct(private readonly int $ttlDays)
    {
        if ($ttlDays < self::MIN_DAYS || $ttlDays > self::MAX_DAYS) {
            throw new InvalidUserDataException(sprintf('The invitation validity must be between %d and %d days, %d given.', self::MIN_DAYS, self::MAX_DAYS, $ttlDays));
        }
    }

    public function ttlDays(): int
    {
        return $this->ttlDays;
    }

    public function expiresAt(\DateTimeImmutable $issuedAt): \DateTimeImmutable
    {
        return $issuedAt->modify(sprintf('+%d days', $this->ttlDays));
    }
}
