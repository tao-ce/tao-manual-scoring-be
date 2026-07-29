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
final class Version20250904192422 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initiate new table and indexes for Test entity';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE tests (
            id VARCHAR(26) NOT NULL,
            locale VARCHAR(25) DEFAULT NULL,
            tao_delivery_id VARCHAR(255) DEFAULT NULL,
            test_title VARCHAR(255) DEFAULT NULL,
            tenant_id VARCHAR(255) DEFAULT NULL,
            test_qti_identifier VARCHAR(255) DEFAULT NULL,
            received_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            outcome_declarations JSON DEFAULT \'[]\',
            PRIMARY KEY(id)
        )'
        );
        $this->addSql('CREATE INDEX test_tao_delivery_id ON tests (tao_delivery_id)');
        $this->addSql('CREATE INDEX test_tao_delivery_id_tenant_id ON tests (tao_delivery_id, tenant_id)');
        $this->addSql('CREATE UNIQUE INDEX test_tao_delivery_id_qti_identifier_locale ON tests (tao_delivery_id, test_qti_identifier, locale)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tests');
    }
}
