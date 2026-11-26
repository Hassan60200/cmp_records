<?php

namespace App\User\Infrastructure\Security;

use App\User\Application\Port\PasswordHasherInterface;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\PasswordHasher\PasswordHasherInterface as SymfonyHasher;

/**
 * Hachage via la configuration security.password_hashers (algorithme "auto").
 */
final class SymfonyPasswordHasher implements PasswordHasherInterface
{
    public function __construct(
        private readonly PasswordHasherFactoryInterface $factory,
    ) {}

    public function hash(string $plainPassword): string
    {
        return $this->hasher()->hash($plainPassword);
    }

    public function verify(string $hash, string $plainPassword): bool
    {
        return '' !== $plainPassword && $this->hasher()->verify($hash, $plainPassword);
    }

    private function hasher(): SymfonyHasher
    {
        return $this->factory->getPasswordHasher(SecurityUser::class);
    }
}
