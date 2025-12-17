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
final class Version20250821090227 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Optimize reconciliation';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX idx_task_submissions_submitted_at_cover ON task_submissions (submitted_at) INCLUDE (task_id);');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IF EXISTS idx_task_submissions_submitted_at_cover;');
    }
}
