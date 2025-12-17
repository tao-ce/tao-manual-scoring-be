<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210610150649 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create session_tokens table';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->hasTable('session_tokens')) {
            return;
        }

        $this->addSql("CREATE TABLE session_tokens (id VARCHAR(26) NOT NULL, user_id VARCHAR(26) DEFAULT NULL, data TEXT NOT NULL, PRIMARY KEY(id))");
        $this->addSql("CREATE INDEX IDX_C5311BD7A76ED395 ON session_tokens (user_id)");
        $this->addSql("COMMENT ON COLUMN session_tokens.data IS '(DC2Type:array)'");
        $this->addSql("ALTER TABLE session_tokens ADD CONSTRAINT FK_C5311BD7A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE");
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if (!$schema->hasTable('session_tokens')) {
            return;
        }

        $this->addSql("DROP TABLE session_tokens");
    }
}
