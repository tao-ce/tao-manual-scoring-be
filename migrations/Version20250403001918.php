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
final class Version20250403001918 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add table delivery execution scorings';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql(<<<'SQL'
            CREATE TABLE delivery_execution_scorings (id VARCHAR(26) NOT NULL, user_id VARCHAR(64) DEFAULT NULL, tao_delivery_execution_id VARCHAR(255) NOT NULL, note VARCHAR(500) DEFAULT NULL, suspicious BOOLEAN DEFAULT false NOT NULL, suspicious_note VARCHAR(500) DEFAULT NULL, PRIMARY KEY(id))
        SQL);
    }
    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            DROP TABLE delivery_execution_scorings
        SQL);
    }
}
