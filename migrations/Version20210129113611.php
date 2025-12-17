<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210129113611 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add source to tasks table';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('tasks')->hasColumn('source')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks ADD source VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('tasks')->hasColumn('source')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks DROP IF EXISTS source');
    }
}
