<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210903072730 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add errors array to session_tokens table';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->getTable('session_tokens')->hasColumn('errors')) {
            return;
        }

        $this->addSql('ALTER TABLE session_tokens ADD errors TEXT DEFAULT NULL');
        $this->addSql("COMMENT ON COLUMN session_tokens.errors IS '(DC2Type:array)'");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->getTable('session_tokens')->hasColumn('errors')) {
            return;
        }

        $this->addSql('ALTER TABLE session_tokens DROP errors');
    }
}
