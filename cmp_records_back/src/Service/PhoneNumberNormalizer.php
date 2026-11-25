<?php

namespace App\Service;

/**
 * Met un numéro de téléphone saisi librement au format stocké en base (10 chiffres, ex. 0612345678).
 * Ne valide pas : la règle "10 chiffres commençant par 0" est une contrainte de l'entité User.
 */
final class PhoneNumberNormalizer
{
    public function normalize(string $phone): string
    {
        // Retire espaces, points et tirets : "+33 6 12-34.56.78" -> "+33612345678"
        $phone = preg_replace('/[\s.\-]+/u', '', $phone) ?? $phone;

        // Indicatif français : "+33612345678" -> "0612345678"
        if (str_starts_with($phone, '+33')) {
            $phone = '0'.substr($phone, 3);
        }

        return $phone;
    }
}
