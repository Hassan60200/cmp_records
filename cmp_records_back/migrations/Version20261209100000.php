<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Couleur d'affichage des services (`service.color`, "#RRGGBB" en majuscules, HexColor), renvoyée par
 * GET /api/booking/services, GET /admin/services et GET /api/booking/slots.
 *
 * up (additif, aucune donnée supprimée) :
 * 1. colonne ajoutée nullable ;
 * 2. une couleur distincte, lisible sur fond sombre (teintes « 400 » de Tailwind, contraste WCAG ≥ 6,5:1 sur
 *    #0A0A0A / #18181B), aux 3 services historiques : recording #FB7185 (rose), mixing #38BDF8 (bleu ciel),
 *    production #FBBF24 (ambre) ;
 * 3. tout autre service (créé depuis l'administration) reçoit la couleur par défaut #94A3B8 (gris ardoise,
 *    HexColor::DEFAULT) ;
 * 4. colonne passée NOT NULL, comme le mapping (sans valeur par défaut SQL : l'application fournit toujours la couleur).
 *
 * down : supprime la colonne (seule la couleur, donnée de présentation, est perdue).
 */
final class Version20261209100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add service.color (display colour #RRGGBB): distinct colours for recording / mixing / production, default for the others';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE service ADD color VARCHAR(7) DEFAULT NULL
        SQL);
        $this->addSql(<<<'SQL'
            UPDATE service SET color = CASE slug
                WHEN 'recording' THEN '#FB7185'
                WHEN 'mixing' THEN '#38BDF8'
                WHEN 'production' THEN '#FBBF24'
                ELSE '#94A3B8'
            END
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE service MODIFY color VARCHAR(7) NOT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE service DROP color
        SQL);
    }
}
