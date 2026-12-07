<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Horaires et fermetures du studio (contexte Booking). Additive : deux nouvelles tables, aucune donnée existante
 * touchée ni convertie.
 * - opening_hours : semaine type, une ligne par jour ISO (1 = lundi … 7 = dimanche), insérée ici avec les horaires
 *   par défaut (ouvert, 09:00-22:00). Heures "HH:MM" en VARCHAR(5) (24:00 = minuit, impossible en TIME).
 * - studio_closure : fermetures exceptionnelles [start_at, end_at[ en heure murale du studio (comme booking),
 *   clé primaire UUID v4.
 * Les réservations existantes hors de ces horaires ne sont ni modifiées ni annulées.
 */
final class Version20261207125258 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create opening_hours (with default 09:00-22:00 every day) and studio_closure';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE opening_hours (day_of_week SMALLINT NOT NULL, is_open TINYINT(1) NOT NULL, opens_at VARCHAR(5) NOT NULL, closes_at VARCHAR(5) NOT NULL, PRIMARY KEY(day_of_week)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        $this->addSql(<<<'SQL'
            CREATE TABLE studio_closure (id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', start_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', end_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', all_day TINYINT(1) NOT NULL, reason VARCHAR(30) NOT NULL, comment VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_STUDIO_CLOSURE_PERIOD (start_at, end_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        // Horaires par défaut : ouvert tous les jours de 09:00 à 22:00
        $this->addSql(<<<'SQL'
            INSERT INTO opening_hours (day_of_week, is_open, opens_at, closes_at) VALUES
                (1, 1, '09:00', '22:00'),
                (2, 1, '09:00', '22:00'),
                (3, 1, '09:00', '22:00'),
                (4, 1, '09:00', '22:00'),
                (5, 1, '09:00', '22:00'),
                (6, 1, '09:00', '22:00'),
                (7, 1, '09:00', '22:00')
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DROP TABLE studio_closure
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE opening_hours
        SQL);
    }
}
