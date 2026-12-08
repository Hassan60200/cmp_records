<?php

namespace App\User\Application\Policy;

use App\User\Domain\Exception\InvalidUserDataException;

/**
 * Règles d'un nouveau mot de passe, communes à l'inscription, à la réinitialisation et au changement
 * depuis l'espace client. Le domaine ne voit que des empreintes : la règle porte sur le mot de passe en clair,
 * avant hachage, d'où sa place dans la couche Application.
 *
 * Règle actuelle (celle de l'inscription, inchangée) : non vide.
 */
final class PasswordPolicy
{
    /**
     * @param string $field nom du champ dans la requête (repris dans le message d'erreur)
     *
     * @throws InvalidUserDataException
     */
    public static function assertAcceptable(string $plainPassword, string $field = 'password'): void
    {
        if ('' === $plainPassword) {
            throw new InvalidUserDataException(sprintf('"%s" must not be blank.', $field));
        }
    }
}
