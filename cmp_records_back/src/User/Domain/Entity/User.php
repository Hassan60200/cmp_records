<?php

namespace App\User\Domain\Entity;

use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Exception\InvalidResetTokenException;
use App\User\Domain\Exception\InvalidUserDataException;
use App\User\Domain\ValueObject\Email;
use App\User\Domain\ValueObject\PersonName;
use App\User\Domain\ValueObject\PhoneNumber;
use App\User\Domain\ValueObject\ResetTokenHash;

/**
 * Compte utilisateur (client ou admin).
 *
 * L'id reste l'INT auto-incrémenté de la table `users` (attribué à l'enregistrement) : le passage en UUID
 * demande une migration de données à valider. Le mot de passe est toujours stocké haché (hachage fait
 * par l'Infrastructure, le domaine ne voit jamais le mot de passe en clair).
 *
 * Pas "final" : Doctrine (PHP < 8.4) génère un proxy par entité.
 */
class User
{
    public const ROLE_CUSTOMER = 'ROLE_CUSTOMER';
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    private const PASSWORD_RESET_TTL = '+1 hour';

    private ?int $id = null;
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $cellPhone;
    private string $password;
    /** @var list<string> */
    private array $roles;
    /** Empreinte SHA-256 du jeton de réinitialisation (jamais le jeton en clair) */
    private ?string $resetTokenHash = null;
    private ?\DateTimeImmutable $resetTokenExpireAt = null;
    /**
     * Date d'inscription. Null pour les comptes créés avant l'ajout de la colonne (Version20261205131405) :
     * leur date d'inscription est inconnue.
     *
     * @phpstan-ignore property.unusedType (NULL est hydraté par Doctrine pour les comptes antérieurs)
     */
    private ?\DateTimeImmutable $createdAt;

    /**
     * @param list<string> $roles
     */
    private function __construct(PersonName $name, Email $email, PhoneNumber $cellPhone, string $passwordHash, array $roles, \DateTimeImmutable $createdAt)
    {
        $this->createdAt = $createdAt;
        $this->firstName = $name->firstName();
        $this->lastName = $name->lastName();
        $this->email = $email->toString();
        $this->cellPhone = $cellPhone->toString();
        $this->setPasswordHash($passwordHash);
        $this->roles = $roles;
    }

    /**
     * Inscription d'un client. L'unicité de l'e-mail est vérifiée par le cas d'usage (elle dépend des autres comptes).
     */
    public static function register(
        PersonName $name,
        Email $email,
        PhoneNumber $cellPhone,
        string $passwordHash,
        ?\DateTimeImmutable $registeredAt = null,
    ): self {
        return new self($name, $email, $cellPhone, $passwordHash, [self::ROLE_CUSTOMER], $registeredAt ?? new \DateTimeImmutable());
    }

    public function promoteToAdmin(): void
    {
        if (!\in_array(self::ROLE_ADMIN, $this->roles, true)) {
            $this->roles[] = self::ROLE_ADMIN;
        }
    }

    /**
     * Modification du profil : seuls les champs fournis (non null) changent.
     */
    public function changeProfile(?string $firstName = null, ?string $lastName = null, ?Email $email = null, ?PhoneNumber $cellPhone = null): void
    {
        $name = PersonName::create($this->firstName, $this->lastName);
        if (null !== $firstName) {
            $name = $name->withFirstName($firstName);
        }
        if (null !== $lastName) {
            $name = $name->withLastName($lastName);
        }

        $this->firstName = $name->firstName();
        $this->lastName = $name->lastName();
        if (null !== $email) {
            $this->email = $email->toString();
        }
        if (null !== $cellPhone) {
            $this->cellPhone = $cellPhone->toString();
        }
    }

    /**
     * Mot de passe oublié : le jeton est valable une heure. Seule son empreinte est conservée,
     * le jeton en clair est transmis au client par e-mail puis oublié.
     */
    public function requestPasswordReset(string $plainToken, \DateTimeImmutable $now): void
    {
        if ('' === $plainToken) {
            throw new InvalidUserDataException('The reset token must not be empty.');
        }

        $this->resetTokenHash = ResetTokenHash::fromPlainToken($plainToken)->toString();
        $this->resetTokenExpireAt = $now->modify(self::PASSWORD_RESET_TTL);
    }

    public function isResetTokenValid(string $plainToken, \DateTimeImmutable $now): bool
    {
        return null !== $this->resetTokenHash
            && '' !== $plainToken
            && ResetTokenHash::fromPlainToken($plainToken)->matches($this->resetTokenHash)
            && null !== $this->resetTokenExpireAt
            && $this->resetTokenExpireAt > $now;
    }

    /**
     * @throws InvalidResetTokenException si le jeton ne correspond pas ou a expiré
     */
    public function resetPassword(string $plainToken, string $newPasswordHash, \DateTimeImmutable $now): void
    {
        if (!$this->isResetTokenValid($plainToken, $now)) {
            throw new InvalidResetTokenException();
        }

        $this->setPasswordHash($newPasswordHash);
        $this->resetTokenHash = null;
        $this->resetTokenExpireAt = null;
    }

    public function getId(): ?UserId
    {
        return null === $this->id ? null : UserId::fromInt($this->id);
    }

    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getEmail(): string { return $this->email; }
    public function getCellPhone(): string { return $this->cellPhone; }
    public function getPasswordHash(): string { return $this->password; }
    public function getResetTokenHash(): ?string { return $this->resetTokenHash; }
    public function getResetTokenExpireAt(): ?\DateTimeImmutable { return $this->resetTokenExpireAt; }
    public function getCreatedAt(): ?\DateTimeImmutable { return $this->createdAt; }

    /**
     * Rôles stockés, plus ROLE_USER toujours présent.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    private function setPasswordHash(string $hash): void
    {
        if ('' === $hash) {
            throw new InvalidUserDataException('The password hash must not be empty.');
        }
        $this->password = $hash;
    }
}
