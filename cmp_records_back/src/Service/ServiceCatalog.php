<?php

namespace App\Service;

use App\Enum\ServiceType;

class ServiceCatalog
{
    public const SERVICES = [
        ServiceType::RECORDING->value => [
            'id' => 1,
            'name' => 'Enregistrement',
            'icon' => 'Mic',
            'description' => 'Session d\'enregistrement en studio professionnel',
        ],
        ServiceType::MIXING->value => [
            'id' => 2,
            'name' => 'Mixage & Mastering',
            'icon' => 'Headphones',
            'description' => 'Mixage et mastering de vos pistes audio',
        ],
        ServiceType::PRODUCTION->value => [
            'id' => 3,
            'name' => 'Production',
            'icon' => 'Music',
            'description' => 'Création d\'instrumentales et production complète',
        ],
    ];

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
