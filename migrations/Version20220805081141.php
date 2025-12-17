<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220805081141 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Change column type from "interpretation" and "long_interpretation"';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outcome_declarations ALTER interpretation TYPE TEXT');
        $this->addSql('ALTER TABLE outcome_declarations ALTER interpretation DROP DEFAULT');
        $this->addSql('ALTER TABLE outcome_declarations ALTER long_interpretation TYPE TEXT');
        $this->addSql('ALTER TABLE outcome_declarations ALTER long_interpretation DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE outcome_declarations ALTER interpretation TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE outcome_declarations ALTER interpretation DROP DEFAULT');
        $this->addSql('ALTER TABLE outcome_declarations ALTER long_interpretation TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE outcome_declarations ALTER long_interpretation DROP DEFAULT');
    }
}
