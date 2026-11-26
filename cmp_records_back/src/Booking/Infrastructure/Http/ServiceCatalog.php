<?php

namespace App\Booking\Infrastructure\Http;

use App\Booking\Domain\Enum\ServiceType;

/**
 * Catalogue exposé au front : id numérique (1, 2, 3), nom, icône et description de chaque ServiceType.
 */
final class ServiceCatalog
{
    public const SERVICES = [
        ServiceType::RECORDING->value => ['id' => 1, 'name' => 'Enregistrement', 'icon' => 'Mic', 'description' => 'Session d\'enregistrement en studio professionnel'],
        ServiceType::MIXING->value    => ['id' => 2, 'name' => 'Mixage & Mastering', 'icon' => 'Headphones', 'description' => 'Mixage et mastering de vos pistes audio'],
        ServiceType::PRODUCTION->value=> ['id' => 3, 'name' => 'Production', 'icon' => 'Music', 'description' => 'Création d\'instrumentales et production complète'],
    ];

    /** Accepte un id numérique (1/2/3) et renvoie l'enum */
    public function fromId(int|string $id): ?ServiceType
    {
        $id = (int) $id;
        foreach (self::SERVICES as $value => $service) {
            if (($service['id'] ?? null) === $id) {
                return ServiceType::from($value); // $value = 'recording' | 'mixing' | 'production'
            }
        }
        return null;
    }

    /** Accepte soit l'id, soit la valeur enum ('recording'...) */
    public function fromValueOrId(string|int $input): ?ServiceType
    {
        if (is_numeric($input)) {
            return $this->fromId((int)$input);
        }
        $enum = ServiceType::tryFrom(strtolower(trim((string)$input)));
        if ($enum) {
            return $enum;
        }
        // (Optionnel) Match sur le nom FR
        $needle = mb_strtolower((string)$input);
        foreach (self::SERVICES as $value => $svc) {
            if (isset($svc['name']) && mb_strtolower($svc['name']) === $needle) {
                return ServiceType::from($value);
            }
        }
        return null;
    }

    /** Pratique pour répondre en cas d’erreur de validation */
    public function allowed(): array
    {
        $out = [];
        foreach (self::SERVICES as $value => $svc) {
            $out[] = ['id' => $svc['id'], 'value' => $value, 'name' => $svc['name']];
        }
        return $out;
    }

    public function getAll(): array
    {
        $result = [];
        foreach (self::SERVICES as $id => $service) {
            $result[] = [
                'id' => $service['id'],
                'name' => $service['name'],
                'icon' => $service['icon'],
                'description' => $service['description'],
            ];
        }
        return $result;
    }
}
