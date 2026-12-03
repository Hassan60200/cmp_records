<?php

namespace App\User\Domain\ValueObject;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Adresse e-mail normalisée (espaces retirés, minuscules) et validée.
 */
final class Email
{
    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = mb_strtolower(trim($value));
        if ('' === $normalized || mb_strlen($normalized) > 255 || false === filter_var($normalized, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidUserDataException('This value is not a valid email address.');
        }

        return new self($normalized);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
