<?php

namespace App\Contact\Domain\ValueObject;

use App\Contact\Domain\Exception\InvalidContactMessageException;

/**
 * Adresse e-mail de l'expéditeur, normalisée (espaces retirés, minuscules) et validée.
 * Propre au contexte Contact : l'expéditeur n'a pas forcément de compte.
 */
final class SenderEmail
{
    public const MAX_LENGTH = 180;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $normalized = mb_strtolower(trim($value));
        if ('' === $normalized) {
            throw new InvalidContactMessageException('L\'adresse e-mail est obligatoire.');
        }
        if (mb_strlen($normalized) > self::MAX_LENGTH || false === filter_var($normalized, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidContactMessageException('L\'adresse e-mail n\'est pas valide.');
        }

        return new self($normalized);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
