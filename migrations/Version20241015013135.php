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
final class Version20241015013135 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE task_submissions (id VARCHAR(26) NOT NULL, task_id VARCHAR(26) DEFAULT NULL, submission_id VARCHAR(26) NOT NULL, task_scores JSON NOT NULL, scored_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, note VARCHAR(500) DEFAULT NULL, bookmarked BOOLEAN NOT NULL, order_number INT NOT NULL, highlights TEXT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_7914C4C58DB60186 ON task_submissions (task_id)');
        $this->addSql('COMMENT ON COLUMN task_submissions.highlights IS \'(DC2Type:array)\'');
        $this->addSql('ALTER TABLE task_submissions ADD CONSTRAINT FK_7914C4C58DB60186 FOREIGN KEY (task_id) REFERENCES tasks (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE task_submissions DROP CONSTRAINT FK_7914C4C58DB60186');
        $this->addSql('DROP TABLE task_submissions');
    }
}
