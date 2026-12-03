<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Symfony\Component\Uid\Uuid;

/**
 * Contexte Booking en DDD : l'agrégat App\Booking\Domain\Entity\Booking est mappé sur la table `booking` existante.
 *
 * Migration purement additive, sans perte de données :
 * - nouvelle colonne `booking.uuid` (identité du domaine, UUID v4), remplie pour les réservations existantes ;
 * - `booking.id` (INT auto-incrémenté) reste la clé primaire : c'est le numéro de réservation exposé par l'API
 *   (aucun id n'est converti, la clé étrangère user_id -> users.id est inchangée).
 *
 * Écrite à la main (comme Version20261125163000) : le diff automatique ne sait pas remplir la colonne
 * avant de la passer en NOT NULL / UNIQUE.
 */
final class Version20261126120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Booking aggregate: add booking.uuid (domain identity), filled for existing rows';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE booking ADD uuid BINARY(16) DEFAULT NULL COMMENT '(DC2Type:uuid)'");

        foreach ($this->connection->fetchFirstColumn('SELECT id FROM booking') as $id) {
            $this->addSql(
                'UPDATE booking SET uuid = :uuid WHERE id = :id',
                ['uuid' => Uuid::v4()->toBinary(), 'id' => (int) $id],
                ['uuid' => ParameterType::BINARY, 'id' => ParameterType::INTEGER],
            );
        }

        $this->addSql("ALTER TABLE booking MODIFY uuid BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)'");
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E00CEDDED17F50A6 ON booking (uuid)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_E00CEDDED17F50A6 ON booking');
        $this->addSql('ALTER TABLE booking DROP uuid');
    }
}
