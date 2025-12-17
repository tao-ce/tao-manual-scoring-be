<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200930114725 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Added highlights property to Task entity';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('tasks')->hasColumn('highlights')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks ADD highlights TEXT NULL');
        $this->addSql('COMMENT ON COLUMN tasks.highlights IS \'(DC2Type:array)\'');
        $this->addSql("UPDATE tasks SET highlights = 'a:0:{}'");
        $this->addSql('ALTER TABLE tasks ALTER highlights SET NOT NULL;');
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('tasks')->hasColumn('highlights')) {
            return;
        }

        $this->addSql('ALTER TABLE tasks DROP highlights');
    }
}
