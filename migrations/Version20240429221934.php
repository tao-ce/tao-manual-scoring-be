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
final class Version20240429221934 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE tenants');
        $this->addSql('DROP INDEX idx_6f0785689033212a');
        $this->addSql('DROP INDEX idx_d3ca2faf126f526e');
        $this->addSql('ALTER TABLE item_attempts ADD attempt INT DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE item_attempts ADD current BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX tao_delivery_execution_id_item_attempt_idx ON item_attempts (tao_delivery_execution_id, item_id, attempt)');
        $this->addSql('CREATE UNIQUE INDEX tao_delivery_execution_id_item_current_partial_idx ON item_attempts (tao_delivery_execution_id, item_id, current) WHERE current=true');
        $this->addSql('DROP INDEX idx_598f87f09033212a');
        $this->addSql('DROP INDEX idx_1483a5e99033212a');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('CREATE TABLE tenants (id VARCHAR(26) NOT NULL, tenant_id VARCHAR(255) NOT NULL, tao_host_name VARCHAR(255) DEFAULT NULL, audience VARCHAR(255) DEFAULT NULL, deployment_ids TEXT DEFAULT NULL, jwks_url VARCHAR(255) DEFAULT NULL, redirect_url VARCHAR(255) DEFAULT NULL, type VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN tenants.deployment_ids IS \'(DC2Type:simple_array)\'');
        $this->addSql('CREATE INDEX idx_6f0785689033212a ON deliveries (tenant_id)');
        $this->addSql('CREATE INDEX idx_1483a5e99033212a ON users (tenant_id)');
        $this->addSql('CREATE INDEX idx_598f87f09033212a ON scoring_projects (tenant_id)');
        $this->addSql('DROP INDEX tao_delivery_execution_id_item_attempt_idx');
        $this->addSql('DROP INDEX tao_delivery_execution_id_item_current_partial_idx');
        $this->addSql('ALTER TABLE item_attempts DROP attempt');
        $this->addSql('ALTER TABLE item_attempts DROP current');
        $this->addSql('CREATE INDEX idx_d3ca2faf126f526e ON item_attempts (tao_delivery_execution_id)');
    }
}
