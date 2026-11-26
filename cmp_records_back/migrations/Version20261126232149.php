<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Jeton de réinitialisation de mot de passe stocké haché : reset_token (en clair) est remplacé par
 * reset_token_hash (SHA-256 hexadécimal). Les jetons en cours sont invalidés (les clients refont « mot de passe oublié »).
 */
final class Version20261126232149 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the password reset token as a SHA-256 hash (pending reset tokens are invalidated)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD reset_token_hash CHAR(64) DEFAULT NULL, DROP reset_token
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_USERS_RESET_TOKEN_HASH ON users (reset_token_hash)
        SQL);
        // Les anciens jetons (en clair) sont supprimés : leur date d'expiration n'a plus d'objet
        $this->addSql('UPDATE users SET reset_token_expire_at = NULL');
    }

    public function down(Schema $schema): void
    {
        // Les empreintes ne peuvent pas redevenir des jetons en clair : les demandes en cours sont perdues
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_USERS_RESET_TOKEN_HASH ON users
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE users ADD reset_token VARCHAR(255) DEFAULT NULL, DROP reset_token_hash
        SQL);
        $this->addSql('UPDATE users SET reset_token_expire_at = NULL');
    }
}
