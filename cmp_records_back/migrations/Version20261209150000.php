<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Comptes clients créés par le studio (POST /admin/users), avec invitation à définir le mot de passe.
 *
 * up (additif, aucune donnée modifiée ni supprimée) :
 * - `users.origin` VARCHAR(20) NOT NULL DEFAULT 'website' (UserOrigin : website = inscription sur le site,
 *   admin = créé par le studio) : la valeur par défaut remplit tous les comptes existants (tous inscrits sur le site)
 *   et reste déclarée dans le mapping. La date de création d'un compte par le studio est `users.created_at`.
 * - `users.password` devient nullable : NULL = mot de passe pas encore défini (invitation en attente, connexion
 *   impossible). Les comptes existants gardent leur empreinte.
 * L'invitation réutilise `reset_token_hash` / `reset_token_expire_at` (empreinte SHA-256 du jeton, échéance) : aucune
 * colonne de jeton ajoutée.
 *
 * down : les comptes encore en attente reçoivent une empreinte inutilisable ('!invitation-pending', résultat d'aucun
 * hachage : aucune connexion possible ; leur lien d'invitation en cours reste utilisable par POST /reset/password),
 * puis `password` redevient NOT NULL et `origin` est supprimée (l'origine des comptes créés par le studio est perdue).
 */
final class Version20261209150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add users.origin (website / admin, default website) and make users.password nullable (admin-created accounts awaiting their password)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD origin VARCHAR(20) DEFAULT 'website' NOT NULL, CHANGE password password VARCHAR(255) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE users SET password = '!invitation-pending' WHERE password IS NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE users DROP origin, CHANGE password password VARCHAR(255) NOT NULL
        SQL);
    }
}
