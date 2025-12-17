<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20201027105415 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Renamed peer_review to read_behind';
    }

    public function up(Schema $schema) : void
    {
        $this->addSql("UPDATE scoring_projects SET scoring_strategy = 'read_behind' WHERE scoring_strategy = 'peer_review'");
    }

    public function down(Schema $schema) : void
    {
        $this->addSql("UPDATE scoring_projects SET scoring_strategy = 'peer_review' WHERE scoring_strategy = 'read_behind'");
    }
}
