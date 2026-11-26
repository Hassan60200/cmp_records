<?php

namespace App\User\Infrastructure\ApiPlatform\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use App\User\Application\ReadModel\UserView;
use App\User\Infrastructure\ApiPlatform\State\DeleteUserProcessor;
use App\User\Infrastructure\ApiPlatform\State\UserProvider;

/**
 * Ressource API Platform « User » (remplace les attributs #[ApiResource] de l'ancienne entité) :
 * GET /api/users/{id} (lu par le front au chargement), GET /api/users, DELETE /api/users/{id}.
 *
 * Inscription : POST /api/registration. Modification du profil : PATCH /api/user/{id}.
 */
#[ApiResource(
    shortName: 'User',
    operations: [
        new Get(security: "is_granted('ROLE_ADMIN') or object.id == user.getId()"),
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Delete(security: "is_granted('ROLE_ADMIN')", processor: DeleteUserProcessor::class),
    ],
    provider: UserProvider::class,
)]
final class UserResource
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public int $id,
        public string $lastName,
        public string $firstName,
        public string $email,
        public string $cellPhone,
        public array $roles,
    ) {}

    public static function fromView(UserView $view): self
    {
        return new self($view->id, $view->lastName, $view->firstName, $view->email, $view->cellPhone, $view->roles);
    }
}
