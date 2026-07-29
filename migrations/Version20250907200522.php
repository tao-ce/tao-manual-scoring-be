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
final class Version20250907200522 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Reference TestAttempt to tasks';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tasks ADD test_attempt_id VARCHAR(26) DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597CAA20852 FOREIGN KEY (test_attempt_id) REFERENCES test_attempts (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_50586597CAA20852 ON tasks (test_attempt_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT FK_50586597CAA20852');
        $this->addSql('DROP INDEX IDX_50586597CAA20852');
        $this->addSql('ALTER TABLE tasks DROP test_attempt_id');
    }
}
