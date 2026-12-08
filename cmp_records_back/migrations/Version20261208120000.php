<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Services gérés en base (contexte Booking) et prix figé des réservations.
 *
 * up :
 * 1. table `service` (clé primaire UUID v4 BINARY(16), slug unique) et insertion des 3 services de l'ancien
 *    catalogue codé en dur (ServiceCatalog / enum ServiceType), mêmes slugs, noms et descriptions, ordre 1/2/3,
 *    actifs, durée minimale 30 min (seule contrainte implicite jusqu'ici : la grille de 30 min), **sans tarif**
 *    (hourly_price_cents NULL = « à définir », mention ajoutée à la description ; pas 0, qui voudrait dire gratuit) ;
 * 2. `booking.service_id` (FK -> service.id) rempli depuis l'ancienne colonne `booking.service` (slug) ;
 * 3. `booking.hourly_price_cents` et `booking.price_cents` (prix figés, NULL pour les réservations existantes :
 *    aucun tarif n'existait à l'époque).
 *
 * L'ancienne colonne `booking.service` n'est **pas supprimée** : elle devient nullable et n'est plus écrite
 * (BookingSchemaListener la déclare pour que le schéma reste valide). Aucune donnée n'est perdue et le retour
 * arrière reste simple ; sa suppression fera l'objet d'une migration ultérieure, une fois cette version validée.
 *
 * down : recopie le slug du service dans `booking.service` (y compris pour les réservations créées depuis),
 * la remet NOT NULL, puis supprime `service_id`, les prix figés et la table `service`. Les prix figés sont perdus
 * (ils n'existaient pas avant). Refusé si une réservation est rattachée à un service créé depuis (slug autre que
 * recording / mixing / production : l'ancienne énumération ne saurait pas le lire).
 */
final class Version20261208120000 extends AbstractMigration
{
    private const LEGACY_SLUGS = "'recording', 'mixing', 'production'";

    public function getDescription(): string
    {
        return 'Create service (3 historic services, no price yet), link booking.service_id and add frozen prices';
    }

    public function up(Schema $schema): void
    {
        $unknown = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM booking WHERE service NOT IN ('.self::LEGACY_SLUGS.')',
        );
        $this->abortIf($unknown > 0, sprintf(
            '%d réservation(s) avec un service hors de recording / mixing / production : à corriger avant la migration.',
            $unknown,
        ));

        $this->addSql(<<<'SQL'
            CREATE TABLE service (id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', slug VARCHAR(50) NOT NULL, name VARCHAR(100) NOT NULL, description VARCHAR(1000) NOT NULL, hourly_price_cents INT DEFAULT NULL, min_duration_minutes INT NOT NULL, is_active TINYINT(1) NOT NULL, display_order INT NOT NULL, created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', updated_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', UNIQUE INDEX UNIQ_SERVICE_SLUG (slug), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        SQL);
        // Ids fixes (UUID v4 générés une fois) : mêmes identités sur toutes les bases
        $this->addSql(<<<'SQL'
            INSERT INTO service (id, slug, name, description, hourly_price_cents, min_duration_minutes, is_active, display_order, created_at, updated_at) VALUES
                (UNHEX('5afa131746ff4281a20562a56baa99e7'), 'recording', 'Enregistrement', 'Session d''enregistrement en studio professionnel. Tarif à définir.', NULL, 30, 1, 1, NOW(), NULL),
                (UNHEX('ed9a83cef79447a6acbabffe801706ad'), 'mixing', 'Mixage & Mastering', 'Mixage et mastering de vos pistes audio. Tarif à définir.', NULL, 30, 1, 2, NOW(), NULL),
                (UNHEX('338ed014bd4d4646a71fd680a4bd6b96'), 'production', 'Production', 'Création d''instrumentales et production complète. Tarif à définir.', NULL, 30, 1, 3, NOW(), NULL)
        SQL);

        $this->addSql(<<<'SQL'
            ALTER TABLE booking ADD service_id BINARY(16) DEFAULT NULL COMMENT '(DC2Type:uuid)', ADD hourly_price_cents INT DEFAULT NULL, ADD price_cents INT DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE booking b INNER JOIN service s ON s.slug = b.service SET b.service_id = s.id
        SQL);
        // Toutes les réservations sont rattachées (contrôle ci-dessus) : la colonne peut devenir obligatoire
        $this->addSql(<<<'SQL'
            ALTER TABLE booking MODIFY service_id BINARY(16) NOT NULL COMMENT '(DC2Type:uuid)', MODIFY service VARCHAR(255) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            CREATE INDEX IDX_BOOKING_SERVICE ON booking (service_id)
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE booking ADD CONSTRAINT FK_BOOKING_SERVICE FOREIGN KEY (service_id) REFERENCES service (id)
        SQL);
    }

    public function down(Schema $schema): void
    {
        $newer = (int) $this->connection->fetchOne(
            'SELECT COUNT(*) FROM booking b INNER JOIN service s ON s.id = b.service_id WHERE s.slug NOT IN ('.self::LEGACY_SLUGS.')',
        );
        $this->abortIf($newer > 0, sprintf(
            '%d réservation(s) rattachée(s) à un service créé après la migration : retour arrière impossible sans perte.',
            $newer,
        ));

        $this->addSql(<<<'SQL'
            UPDATE booking b INNER JOIN service s ON s.id = b.service_id SET b.service = s.slug
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE booking DROP FOREIGN KEY FK_BOOKING_SERVICE
        SQL);
        $this->addSql(<<<'SQL'
            DROP INDEX IDX_BOOKING_SERVICE ON booking
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE booking DROP service_id, DROP hourly_price_cents, DROP price_cents, MODIFY service VARCHAR(255) NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            DROP TABLE service
        SQL);
    }
}
