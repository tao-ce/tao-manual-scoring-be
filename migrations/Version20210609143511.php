<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210609143511 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add LTI 1.3 related fields to the Tenant entity';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('tenants')) {
            return;
        }

        if (!$schema->getTable('tenants')->hasColumn('audience')) {
            $this->addSql("ALTER TABLE tenants ADD audience VARCHAR(255) DEFAULT NULL");
        }

        if (!$schema->getTable('tenants')->hasColumn('deployment_ids')) {
            $this->addSql("ALTER TABLE tenants ADD deployment_ids TEXT DEFAULT NULL");
            $this->addSql("COMMENT ON COLUMN tenants.deployment_ids IS '(DC2Type:simple_array)'");
        }

        if (!$schema->getTable('tenants')->hasColumn('jwks_url')) {
            $this->addSql("ALTER TABLE tenants ADD jwks_url VARCHAR(255) DEFAULT NULL");
        }
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('tenants')) {
            return;
        }

        if ($schema->getTable('tenants')->hasColumn('audience')) {
            $this->addSql("ALTER TABLE tenants DROP audience");
        }

        if ($schema->getTable('tenants')->hasColumn('deployment_ids')) {
            $this->addSql("ALTER TABLE tenants DROP deployment_ids");
        }

        if ($schema->getTable('tenants')->hasColumn('jwks_url')) {
            $this->addSql("ALTER TABLE tenants DROP jwks_url");
        }
    }
}
