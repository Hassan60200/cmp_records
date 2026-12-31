<?php

namespace App\User\Infrastructure\Http;

/**
 * Contrôle de forme des corps JSON du contexte User (inscription, création d'un client par le studio) : champs
 * obligatoires de type chaîne, même message d'erreur partout. Le contenu (e-mail, nom, téléphone) est validé ensuite
 * par les value objects du domaine.
 */
final class RequiredStringFields
{
    /**
     * Message d'erreur du premier champ absent ou non chaîne, dans l'ordre donné ; null si tous sont présents.
     *
     * @param array<mixed>      $data
     * @param list<string>      $fields
     */
    public static function firstError(array $data, array $fields): ?string
    {
        foreach ($fields as $field) {
            if (!\is_string($data[$field] ?? null)) {
                return sprintf('"%s" is required and must be a string.', $field);
            }
        }

        return null;
    }
}
