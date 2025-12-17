<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200930134715 extends AbstractMigration
{
    public function getDescription() : string
    {
        return 'Change enrollment role names';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE enrollments SET role = 'scorer' WHERE role = 'ROLE_SCORER'");
        $this->addSql("UPDATE enrollments SET role = 'reviewer' WHERE role = 'ROLE_REVIEWER'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE enrollments SET role = 'ROLE_SCORER' WHERE role = 'scorer'");
        $this->addSql("UPDATE enrollments SET role = 'ROLE_REVIEWER' WHERE role = 'reviewer'");
    }
}
