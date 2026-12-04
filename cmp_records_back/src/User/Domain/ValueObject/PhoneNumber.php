<?php

namespace App\User\Domain\ValueObject;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Numéro de téléphone français, stocké sous forme normalisée : 10 chiffres commençant par 0
 * (ex. "0612345678", colonne VARCHAR(10)).
 *
 * Saisies acceptées : espaces, points et tirets ignorés ; préfixe international "+33" ou "0033"
 * remplacé par "0" ("+33 6 12 34 56 78" → "0612345678").
 */
final class PhoneNumber
{
    public const MAX_LENGTH = 10;

    private const INVALID_FORMAT_MESSAGE = 'Le numéro de téléphone doit contenir 10 chiffres et commencer par 0 (ex. 06 12 34 56 78).';

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        // Séparateurs tolérés : espaces (y compris insécables), points, tirets
        $normalized = preg_replace('/[\s\x{00A0}\x{202F}.\-]+/u', '', $value);
        if (null === $normalized) {
            // Chaîne non UTF-8 valide
            throw new InvalidUserDataException(self::INVALID_FORMAT_MESSAGE);
        }
        if ('' === $normalized) {
            throw new InvalidUserDataException('Le numéro de téléphone est obligatoire.');
        }

        // Indicatif international français → préfixe national 0
        if (str_starts_with($normalized, '+33')) {
            $normalized = '0'.substr($normalized, 3);
        } elseif (str_starts_with($normalized, '0033')) {
            $normalized = '0'.substr($normalized, 4);
        }

        if (1 !== preg_match('/\A0\d{9}\z/', $normalized)) {
            throw new InvalidUserDataException(self::INVALID_FORMAT_MESSAGE);
        }

        return new self($normalized);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
