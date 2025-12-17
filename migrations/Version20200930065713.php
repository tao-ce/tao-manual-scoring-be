<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200930065713 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change the assignment strategies names';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE scoring_projects SET assignment_strategy = 'item_category_based' where assignment_strategy = 'itemScoringGroupId'");
        $this->addSql("UPDATE scoring_projects SET assignment_strategy = 'test_taker_group_based' where assignment_strategy = 'testTakerScoringGroupId'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE scoring_projects SET assignment_strategy = 'itemScoringGroupId' where assignment_strategy = 'item_category_based'");
        $this->addSql("UPDATE scoring_projects SET assignment_strategy = 'testTakerScoringGroupId' where assignment_strategy = 'test_taker_group_based'");
    }
}
