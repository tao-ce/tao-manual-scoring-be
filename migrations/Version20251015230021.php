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
final class Version20251015230021 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add isAppeal flag for SessionToken';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_tokens ADD appeal BOOLEAN DEFAULT false NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE session_tokens DROP appeal');
    }
}
