<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250308161301 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add locale, update unique index on items to include locale';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX item_tao_delivery_id_qti_identifier');
        $this->addSql('ALTER TABLE items ADD locale VARCHAR(25) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX item_tao_delivery_id_qti_identifier_locale ON items (tao_delivery_id, qti_identifier, locale)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX item_tao_delivery_id_qti_identifier_locale');
        $this->addSql('ALTER TABLE items DROP locale');
        $this->addSql('CREATE UNIQUE INDEX item_tao_delivery_id_qti_identifier ON items (tao_delivery_id, qti_identifier)');
    }
}
