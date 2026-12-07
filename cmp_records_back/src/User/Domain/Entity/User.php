<?php

namespace App\User\Domain\Entity;

use App\Shared\Domain\Event\RecordsDomainEvents;
use App\Shared\Domain\ValueObject\UserId;
use App\User\Domain\Event\UserAccountDeleted;
use App\User\Domain\Event\UserPasswordChanged;
use App\User\Domain\Exception\AccountDeletedException;
use App\User\Domain\Exception\AdminAccountDeletionForbiddenException;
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
 * Suppression du compte par le client (deleteAccount) : anonymisation, pas de suppression de la ligne.
 * Les réservations passées restent rattachées à l'id (statistiques), les données personnelles sont effacées
 * et la connexion devient impossible (e-mail remplacé, mot de passe inutilisable).
 *
 * Pas "final" : Doctrine (PHP < 8.4) génère un proxy par entité.
 */
class User
{
    use RecordsDomainEvents;

    public const ROLE_CUSTOMER = 'ROLE_CUSTOMER';
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    private const PASSWORD_RESET_TTL = '+1 hour';

    /** Nom affiché à la place de celui d'un compte supprimé (listes admin des réservations passées). */
    public const DELETED_FIRST_NAME = 'Compte';
    public const DELETED_LAST_NAME = 'supprimé';
    /**
     * Adresse d'un compte supprimé : unique (contrainte sur users.email), dans le domaine réservé ".invalid"
     * (RFC 2606, jamais délivrable) ; elle libère l'adresse réelle, qui peut servir à une nouvelle inscription.
     */
    private const DELETED_EMAIL_PATTERN = 'deleted-%d@account.invalid';
    /**
     * Empreinte de mot de passe inutilisable : ce n'est le résultat d'aucun hachage, aucune saisie ne la vérifie.
     */
    public const UNUSABLE_PASSWORD_HASH = '!deleted';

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
    /** Date de suppression du compte par le client ; null tant que le compte est actif. */
    private ?\DateTimeImmutable $deletedAt = null;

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
        $this->assertNotDeleted();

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
        $this->assertNotDeleted();
        if ('' === $plainToken) {
            throw new InvalidUserDataException('The reset token must not be empty.');
        }

        $this->resetTokenHash = ResetTokenHash::fromPlainToken($plainToken)->toString();
        $this->resetTokenExpireAt = $now->modify(self::PASSWORD_RESET_TTL);
    }

    public function isResetTokenValid(string $plainToken, \DateTimeImmutable $now): bool
    {
        return !$this->isDeleted()
            && null !== $this->resetTokenHash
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
        $this->clearResetToken();
    }

    /**
     * Changement du mot de passe par le client connecté. Le mot de passe actuel est vérifié par le cas d'usage
     * (le domaine ne voit que des empreintes). Une demande de réinitialisation en cours est annulée : le lien
     * reçu par e-mail ne doit plus permettre de remplacer le nouveau mot de passe.
     *
     * @throws AccountDeletedException si le compte a été supprimé
     */
    public function changePassword(string $newPasswordHash, \DateTimeImmutable $now): void
    {
        $this->assertNotDeleted();

        $this->setPasswordHash($newPasswordHash);
        $this->clearResetToken();
        $this->recordThat(new UserPasswordChanged($this->requireId(), $now));
    }

    /**
     * Suppression du compte par le client : anonymisation.
     *
     * - nom, e-mail, téléphone effacés (e-mail remplacé par une adresse unique non délivrable, l'adresse réelle
     *   redevient libre) ; mot de passe inutilisable, jeton de réinitialisation supprimé : plus aucune connexion
     *   possible, et un JWT encore valide ne retrouve plus le compte (il porte l'ancienne adresse) ;
     * - conservés : l'id (les réservations passées y restent rattachées), la date d'inscription et les rôles
     *   (statistiques : nouveaux clients par date d'inscription), la date de suppression.
     *
     * L'annulation des réservations à venir et l'effacement des messages de contact sont orchestrés par
     * le cas d'usage, **avant** cet appel (les e-mails d'annulation partent à l'adresse réelle).
     *
     * @throws AccountDeletedException si le compte est déjà supprimé
     * @throws AdminAccountDeletionForbiddenException pour un compte administrateur
     */
    public function deleteAccount(\DateTimeImmutable $now): void
    {
        $this->assertCanBeDeleted();
        $id = $this->requireId();

        $this->firstName = self::DELETED_FIRST_NAME;
        $this->lastName = self::DELETED_LAST_NAME;
        $this->email = sprintf(self::DELETED_EMAIL_PATTERN, $id->toInt());
        $this->cellPhone = '';
        $this->password = self::UNUSABLE_PASSWORD_HASH;
        $this->clearResetToken();
        $this->deletedAt = $now;

        $this->recordThat(new UserAccountDeleted($id, $now));
    }

    /**
     * Vérifications préalables à la suppression, appelées aussi par le cas d'usage avant d'annuler les réservations.
     *
     * @throws AccountDeletedException si le compte est déjà supprimé
     * @throws AdminAccountDeletionForbiddenException pour un compte administrateur
     */
    public function assertCanBeDeleted(): void
    {
        $this->assertNotDeleted();
        if ($this->isAdmin()) {
            throw new AdminAccountDeletionForbiddenException();
        }
    }

    public function isDeleted(): bool
    {
        return null !== $this->deletedAt;
    }

    public function isAdmin(): bool
    {
        return \in_array(self::ROLE_ADMIN, $this->roles, true);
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
    public function getDeletedAt(): ?\DateTimeImmutable { return $this->deletedAt; }

    /**
     * Rôles stockés, plus ROLE_USER toujours présent.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    private function assertNotDeleted(): void
    {
        if ($this->isDeleted()) {
            throw new AccountDeletedException();
        }
    }

    private function clearResetToken(): void
    {
        $this->resetTokenHash = null;
        $this->resetTokenExpireAt = null;
    }

    private function requireId(): UserId
    {
        return $this->getId() ?? throw new \LogicException('The user must be saved before this operation.');
    }

    private function setPasswordHash(string $hash): void
    {
        if ('' === $hash) {
            throw new InvalidUserDataException('The password hash must not be empty.');
        }
        $this->password = $hash;
    }
}
