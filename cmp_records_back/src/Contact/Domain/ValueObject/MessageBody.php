<?php

namespace App\Contact\Domain\ValueObject;

use App\Contact\Domain\Exception\InvalidContactMessageException;

/**
 * Corps du message : non vide, 5000 caractères maximum (retours à la ligne autorisés).
 */
final class MessageBody
{
    public const MAX_LENGTH = 5000;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if ('' === $value) {
            throw new InvalidContactMessageException('Le message est obligatoire.');
        }
        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InvalidContactMessageException(sprintf('Le message ne doit pas dépasser %d caractères.', self::MAX_LENGTH));
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
