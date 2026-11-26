<?php

namespace App\User\Domain\ValueObject;

/**
 * Empreinte SHA-256 (hexadécimale, 64 caractères) d'un jeton de réinitialisation de mot de passe.
 *
 * Seule l'empreinte est stockée : le jeton en clair n'existe que dans l'e-mail envoyé au client,
 * une fuite de la base ne permet donc pas de réinitialiser un mot de passe. Un SHA-256 simple suffit
 * (pas de sel ni de hachage lent) car le jeton est aléatoire sur 256 bits, et il permet la recherche par empreinte.
 */
final class ResetTokenHash
{
    private function __construct(
        private readonly string $hash,
    ) {}

    public static function fromPlainToken(string $plainToken): self
    {
        return new self(hash('sha256', $plainToken));
    }

    public function matches(string $storedHash): bool
    {
        return hash_equals($storedHash, $this->hash);
    }

    public function toString(): string
    {
        return $this->hash;
    }
}
