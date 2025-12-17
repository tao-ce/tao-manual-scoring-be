<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20201016095827 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Added type to tasks.';
    }

    public function up(Schema $schema) : void
    {
        if ($schema->getTable('tasks')->hasColumn('type')) {
            return;
        }
        
        $this->addSql('ALTER TABLE tasks ADD IF NOT EXISTS type VARCHAR(255) DEFAULT NULL');
        $this->addSql("UPDATE tasks SET type = 'scoring'");
        $this->addSql('ALTER TABLE tasks ALTER type SET NOT NULL;');
    }

    public function down(Schema $schema) : void
    {
        $this->addSql('ALTER TABLE tasks DROP IF EXISTS type');
    }
}
