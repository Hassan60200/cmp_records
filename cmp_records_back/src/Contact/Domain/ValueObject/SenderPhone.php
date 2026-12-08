<?php

namespace App\Contact\Domain\ValueObject;

use App\Contact\Domain\Exception\InvalidContactMessageException;

/**
 * Téléphone de l'expéditeur (facultatif dans le formulaire) : chiffres, espaces et « + . - ( ) »,
 * entre 6 et 30 caractères. Format libre : l'expéditeur peut être à l'étranger.
 */
final class SenderPhone
{
    public const MAX_LENGTH = 30;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if (1 !== preg_match('/^\+?[0-9 .()\-]{6,'.(self::MAX_LENGTH - 1).'}$/', $value)) {
            throw new InvalidContactMessageException('Le numéro de téléphone n\'est pas valide.');
        }

        return new self($value);
    }

    /**
     * Champ facultatif : null ou chaîne vide → pas de téléphone.
     */
    public static function fromNullable(?string $value): ?self
    {
        return null === $value || '' === trim($value) ? null : self::fromString($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
