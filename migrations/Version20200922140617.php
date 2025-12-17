<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200922140617 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Added Enrollment => Task relation; removed User => Task relation and assignment criterion';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('tasks')->hasColumn('enrollment_id')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT IF EXISTS fk_5058659759ec7d60');
        $this->addSql('DROP INDEX IF EXISTS idx_5058659759ec7d60');
        $this->addSql('ALTER TABLE tasks DROP IF EXISTS assignment_criterion');
        $this->addSql('ALTER TABLE tasks RENAME COLUMN assignee_id TO enrollment_id');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_505865978F7DB25B FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_505865978F7DB25B ON tasks (enrollment_id)');
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('tasks')->hasColumn('assignee_id')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT IF EXISTS FK_505865978F7DB25B');
        $this->addSql('DROP INDEX IF EXISTS IDX_505865978F7DB25B');
        $this->addSql('ALTER TABLE tasks ADD IF NOT EXISTS assignment_criterion VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks RENAME COLUMN enrollment_id TO assignee_id');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT fk_5058659759ec7d60 FOREIGN KEY (assignee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IF NOT EXISTS idx_5058659759ec7d60 ON tasks (assignee_id)');
    }
}
