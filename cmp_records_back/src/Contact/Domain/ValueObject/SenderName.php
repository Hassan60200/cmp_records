<?php

namespace App\Contact\Domain\ValueObject;

use App\Contact\Domain\Exception\InvalidContactMessageException;

/**
 * Nom de l'expéditeur : non vide, une seule ligne, 100 caractères maximum.
 */
final class SenderName
{
    public const MAX_LENGTH = 100;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if ('' === $value) {
            throw new InvalidContactMessageException('Le nom est obligatoire.');
        }
        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InvalidContactMessageException(sprintf('Le nom ne doit pas dépasser %d caractères.', self::MAX_LENGTH));
        }
        if (1 === preg_match('/[\x00-\x1F\x7F]/u', $value)) {
            throw new InvalidContactMessageException('Le nom ne doit tenir que sur une seule ligne.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
