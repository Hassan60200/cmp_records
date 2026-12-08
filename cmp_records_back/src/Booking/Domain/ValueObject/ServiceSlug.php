<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidServiceException;

/**
 * Identifiant lisible et stable d'un service ("recording", "mixing", "production"…) : minuscules, chiffres et
 * tirets, 2 à 50 caractères. Il ne change jamais après la création du service (le front et les statistiques
 * s'y réfèrent).
 */
final class ServiceSlug
{
    public const MAX_LENGTH = 50;
    private const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    private function __construct(
        private readonly string $value,
    ) {}

    /**
     * @throws InvalidServiceException si le format est invalide
     */
    public static function fromString(string $value): self
    {
        if (\strlen($value) < 2 || \strlen($value) > self::MAX_LENGTH || 1 !== preg_match(self::PATTERN, $value)) {
            throw new InvalidServiceException(sprintf(
                'Le slug doit faire de 2 à %d caractères : lettres minuscules sans accent, chiffres et tirets (ex. "home-studio").',
                self::MAX_LENGTH,
            ));
        }

        return new self($value);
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
