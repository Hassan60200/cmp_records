<?php

namespace App\User\Domain\ValueObject;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Numéro de portable : 10 caractères maximum (format français, colonne VARCHAR(10)).
 */
final class PhoneNumber
{
    public const MAX_LENGTH = 10;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if ('' === $value) {
            throw new InvalidUserDataException('"cellPhone" must not be blank.');
        }
        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InvalidUserDataException('"cellPhone" must be at most 10 characters.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
