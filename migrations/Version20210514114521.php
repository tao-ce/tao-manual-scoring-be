<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210514114521 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Pluralize table name';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('tenant') && !$schema->hasTable('tenants')) {
            $this->addSql('ALTER TABLE tenant RENAME TO tenants');
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('tenants') && !$schema->hasTable('tenant')) {
            $this->addSql('ALTER TABLE tenants RENAME TO tenant');
        }
    }
}
