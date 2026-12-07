<?php

namespace App\User\Application\Query\Authenticate;

use App\User\Application\Port\PasswordHasherInterface;
use App\User\Application\ReadModel\UserView;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\Repository\UserRepositoryInterface;
use App\User\Domain\ValueObject\Email;

/**
 * Vérifie e-mail + mot de passe. Renvoie null dans tous les cas d'échec (même réponse que le compte existe ou non).
 * L'émission du JWT est faite par l'Infrastructure.
 */
final class AuthenticateHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasherInterface $hasher,
    ) {}

    public function __invoke(AuthenticateQuery $query): ?UserView
    {
        try {
            $user = $this->users->findByEmail(Email::fromString($query->email));
        } catch (InvalidUserDataException) {
            return null;
        }

        // Compte supprimé : jamais d'authentification (son mot de passe est de toute façon inutilisable)
        if (null === $user || $user->isDeleted() || !$this->hasher->verify($user->getPasswordHash(), $query->plainPassword)) {
            return null;
        }

        return UserView::fromUser($user);
    }
}
