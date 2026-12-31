<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidServiceException;

/**
 * Couleur d'affichage d'un service (calendrier, listes) : "#RRGGBB" exactement, 6 chiffres hexadécimaux.
 *
 * Tout autre format est refusé (pas de forme courte "#RGB", pas d'alpha "#RRGGBBAA", pas de nom CSS, pas d'espaces,
 * "#" obligatoire). Casse normalisée en **majuscules** ("#fb7185" → "#FB7185") : une seule écriture par couleur,
 * comparaisons simples, valeur stockée et renvoyée par l'API toujours identique.
 */
final class HexColor
{
    /** Couleur d'un service créé sans couleur (gris ardoise clair, lisible sur fond sombre). */
    public const DEFAULT = '#94A3B8';
    private const PATTERN = '/^#[0-9A-Fa-f]{6}$/D';

    private function __construct(
        private readonly string $value,
    ) {}

    /**
     * @throws InvalidServiceException si le format n'est pas "#RRGGBB"
     */
    public static function fromString(string $value): self
    {
        if (1 !== preg_match(self::PATTERN, $value)) {
            throw new InvalidServiceException('La couleur doit être au format hexadécimal #RRGGBB (ex. "#38BDF8").');
        }

        return new self(strtoupper($value));
    }

    public static function default(): self
    {
        return new self(self::DEFAULT);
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
