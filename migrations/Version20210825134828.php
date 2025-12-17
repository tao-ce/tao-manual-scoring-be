<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210825134828 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add type property to tenant';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        $this->abortIf(
            !$schema->hasTable('tenants'),
            'Unable to add `type` column: table does not exist'
        );

        if ($schema->getTable('tenants')->hasColumn('type')) {
            return;
        }

        $this->addSql("ALTER TABLE tenants ADD type VARCHAR(255) NOT NULL DEFAULT 'DeliverTerre'");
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

        if (!$schema->getTable('tenants')->hasColumn('type')) {
            return;
        }

        $this->addSql('ALTER TABLE tenants DROP type');
    }
}
