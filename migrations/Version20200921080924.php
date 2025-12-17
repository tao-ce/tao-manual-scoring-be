<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200921080924 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Making test-taker group identifier scalar';
    }

    public function up(Schema $schema) : void
    {
        $this->addSql('ALTER TABLE item_attempts ADD IF NOT EXISTS tao_test_taker_group_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE item_attempts DROP IF EXISTS tao_test_taker_group_ids');
    }

    public function down(Schema $schema) : void
    {
        $this->addSql('ALTER TABLE item_attempts ADD IF NOT EXISTS tao_test_taker_group_ids TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE item_attempts DROP IF EXISTS tao_test_taker_group_id');
        $this->addSql('COMMENT ON COLUMN item_attempts.tao_test_taker_group_ids IS \'(DC2Type:array)\'');
    }
}
