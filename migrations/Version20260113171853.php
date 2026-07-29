<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260113171853 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add external_session_id, is_interrupted to session token.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_tokens ADD COLUMN external_session_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE session_tokens ADD COLUMN is_interrupted BOOLEAN DEFAULT false');
        $this->addSql('CREATE INDEX idx_session_tokens_external_session_id ON session_tokens (external_session_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX idx_session_tokens_external_session_id');
        $this->addSql('ALTER TABLE session_tokens DROP COLUMN external_session_id');
        $this->addSql('ALTER TABLE session_tokens DROP COLUMN is_interrupted');
    }
}
