<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20201014105503 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Added scoring_strategy_config field to scoring_projects';
    }

    public function up(Schema $schema) : void
    {
        $this->addSql('ALTER TABLE scoring_projects ADD IF NOT EXISTS scoring_strategy_config JSON NULL');
        $this->addSql('COMMENT ON COLUMN scoring_projects.scoring_strategy_config IS \'(DC2Type:json)\'');
    }

    public function down(Schema $schema) : void
    {
        $this->addSql('ALTER TABLE scoring_projects DROP IF EXISTS scoring_strategy_config');
    }
}
