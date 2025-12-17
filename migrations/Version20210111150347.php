<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210111150347 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add table scoring_violations';
    }

    public function up(Schema $schema): void
    {
        if ($schema->hasTable('scoring_violations')) {
            return;
        }

        $this->addSql('CREATE TABLE IF NOT EXISTS scoring_violations (id SERIAL NOT NULL, task_id INT NOT NULL, reportee_id INT NOT NULL, reporter_id INT NOT NULL, item_id INT NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, description TEXT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_AA8E9FE2E1CFE6F5 ON scoring_violations (reporter_id)');
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS UNIQ_AA8E9FE2A76ED395 ON scoring_violations (reportee_id,item_id)');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2A76ED395 FOREIGN KEY (task_id) REFERENCES tasks (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2E1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2E1CFE6F6 FOREIGN KEY (reportee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2126F525E FOREIGN KEY (item_id) REFERENCES items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS scoring_violations');
    }
}
