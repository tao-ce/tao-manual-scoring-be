<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210120125852 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the relation between scoring_violations and tasks';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->getTable('scoring_violations')->hasColumn('task_id')) {
            return;
        }

        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT IF EXISTS fk_aa8e9fe2a76ed395;');
        $this->addSql('DROP INDEX IF EXISTS idx_aa8e9fe28db60186;');
        $this->addSql('ALTER TABLE scoring_violations DROP task_id;');
    }

    public function down(Schema $schema): void
    {
        if ($schema->getTable('scoring_violations')->hasColumn('task_id')) {
            return;
        }

        $this->addSql('ALTER TABLE scoring_violations ADD task_id INT NOT NULL;');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE28DB60186 FOREIGN KEY (task_id) REFERENCES tasks (id) NOT DEFERRABLE INITIALLY IMMEDIATE;');
        $this->addSql('CREATE INDEX IDX_AA8E9FE28DB60186 ON scoring_violations (task_id);');
    }
}
