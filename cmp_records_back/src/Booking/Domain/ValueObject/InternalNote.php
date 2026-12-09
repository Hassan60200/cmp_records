<?php

namespace App\Booking\Domain\ValueObject;

use App\Booking\Domain\Exception\InvalidInternalNoteException;

/**
 * Note interne du studio sur une réservation (ex. « vient avec un batteur », « reste 50 € à régler »).
 * Jamais visible par le client. Texte libre de 1 à 1000 caractères (comptés en caractères, pas en octets :
 * mb_strlen), espaces de début et de fin retirés. Une note vide n'existe pas : elle s'efface (fromNullable → null).
 */
final class InternalNote
{
    public const MAX_LENGTH = 1000;

    private function __construct(
        private readonly string $text,
    ) {}

    /**
     * @throws InvalidInternalNoteException si la note est vide ou dépasse 1000 caractères
     */
    public static function fromString(string $text): self
    {
        $text = trim($text);
        if ('' === $text) {
            throw new InvalidInternalNoteException('La note interne ne peut pas être vide (envoyez null pour l\'effacer).');
        }
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw new InvalidInternalNoteException('La note interne doit être un texte UTF-8 valide.');
        }
        if (mb_strlen($text, 'UTF-8') > self::MAX_LENGTH) {
            throw new InvalidInternalNoteException(sprintf('La note interne ne peut pas dépasser %d caractères.', self::MAX_LENGTH));
        }

        return new self($text);
    }

    /**
     * null, chaîne vide ou composée d'espaces → null (pas de note : effacement).
     *
     * @throws InvalidInternalNoteException si la note dépasse 1000 caractères
     */
    public static function fromNullable(?string $text): ?self
    {
        return null === $text || '' === trim($text) ? null : self::fromString($text);
    }

    public function toString(): string
    {
        return $this->text;
    }

    public function equals(self $other): bool
    {
        return $this->text === $other->text;
    }
}
