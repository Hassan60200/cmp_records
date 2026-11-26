<?php

namespace App\Shared\Domain\ValueObject;

/**
 * Identifiant d'un utilisateur, partagé entre les contextes (Booking référence son client par cet id).
 *
 * Entier tant que la table `users` garde son id auto-incrémenté : le passage en UUID demande
 * une migration de données explicite, à valider avant d'être écrite.
 */
final class UserId
{
    private function __construct(private readonly int $value)
    {
    }

    public static function fromInt(int $value): self
    {
        if ($value <= 0) {
            throw new \InvalidArgumentException('A user id must be a positive integer.');
        }

        return new self($value);
    }

    public function toInt(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
