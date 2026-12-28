<?php

namespace App\User\Infrastructure\Security;

use App\User\Application\ReadModel\UserView;
use App\User\Domain\Entity\User;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Adaptateur entre le compte du domaine et le composant Security (firewall, JWT, is_granted).
 * Identifiant de connexion : l'e-mail (porté par le JWT).
 */
final class SecurityUser implements UserInterface, PasswordAuthenticatedUserInterface
{
    /**
     * @param list<string> $roles
     */
    private function __construct(
        private readonly int $id,
        private readonly string $email,
        private readonly array $roles,
        private readonly ?string $password,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self((int) $user->getId()?->toInt(), $user->getEmail(), $user->getRoles(), $user->getPasswordHash());
    }

    public static function fromView(UserView $view): self
    {
        return new self($view->id, $view->email, $view->roles, null);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUserIdentifier(): string
    {
        // Toujours rempli par un compte du domaine (Email validé) ; garde exigée par le contrat de UserInterface
        if ('' === $this->email) {
            throw new \LogicException('Compte sans adresse e-mail : aucun identifiant de connexion.');
        }

        return $this->email;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function eraseCredentials(): void
    {
    }
}
