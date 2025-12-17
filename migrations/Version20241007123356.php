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
final class Version20241007123356 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE task_scores DROP CONSTRAINT fk_3cf9b38d224687ce');
        $this->addSql('ALTER TABLE items DROP CONSTRAINT fk_e11ee94d12136921');
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT fk_6f078568e90e7665');
        $this->addSql('DROP INDEX idx_e11ee94d12136921');
        $this->addSql('ALTER TABLE items ADD tao_delivery_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD test_title VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD tenant_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD test_qti_identifier VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD received_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD outcome_declarations JSON DEFAULT \'[]\'');
        $this->addSql('CREATE UNIQUE INDEX item_tao_delivery_id_qti_identifier ON items (tao_delivery_id, qti_identifier)');
        $this->addSql('DROP INDEX idx_3cf9b38d224687ce');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT fk_6f078568e90e7665 FOREIGN KEY (scoring_project_id) REFERENCES scoring_projects (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('DROP INDEX item_tao_delivery_id_qti_identifier');
        $this->addSql('ALTER TABLE items DROP tao_delivery_id');
        $this->addSql('ALTER TABLE items DROP test_title');
        $this->addSql('ALTER TABLE items DROP tenant_id');
        $this->addSql('ALTER TABLE items DROP test_qti_identifier');
        $this->addSql('ALTER TABLE items DROP received_at');
        $this->addSql('ALTER TABLE items DROP outcome_declarations');
        $this->addSql('ALTER TABLE items ADD CONSTRAINT fk_e11ee94d12136921 FOREIGN KEY (delivery_id) REFERENCES deliveries (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_e11ee94d12136921 ON items (delivery_id)');
        $this->addSql('ALTER TABLE task_scores ADD CONSTRAINT fk_3cf9b38d224687ce FOREIGN KEY (outcome_declaration_id) REFERENCES outcome_declarations (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_3cf9b38d224687ce ON task_scores (outcome_declaration_id)');
    }
}
