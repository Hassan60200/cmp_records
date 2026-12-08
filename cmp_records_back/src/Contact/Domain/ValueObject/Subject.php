<?php

namespace App\Contact\Domain\ValueObject;

use App\Contact\Domain\Exception\InvalidContactMessageException;

/**
 * Sujet du message : non vide, une seule ligne (il sert d'objet à l'e-mail envoyé au studio), 150 caractères maximum.
 * Libre : le formulaire du site envoie un code (« booking », « pricing »…), mais rien n'impose cette liste.
 */
final class Subject
{
    public const MAX_LENGTH = 150;

    private function __construct(private readonly string $value)
    {
    }

    public static function fromString(string $value): self
    {
        $value = trim($value);
        if ('' === $value) {
            throw new InvalidContactMessageException('Le sujet est obligatoire.');
        }
        if (mb_strlen($value) > self::MAX_LENGTH) {
            throw new InvalidContactMessageException(sprintf('Le sujet ne doit pas dépasser %d caractères.', self::MAX_LENGTH));
        }
        if (1 === preg_match('/[\x00-\x1F\x7F]/u', $value)) {
            throw new InvalidContactMessageException('Le sujet ne doit tenir que sur une seule ligne.');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
