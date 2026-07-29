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
final class Version20250730230717 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Not Enough Basis for Assessment flag on delivery_execution_scorings table.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE delivery_execution_scorings ADD not_enough_basis_for_assessment BOOLEAN DEFAULT false NOT NULL
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE delivery_execution_scorings ADD not_enough_basis_for_assessment_note VARCHAR(500) DEFAULT NULL
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            ALTER TABLE delivery_execution_scorings DROP COLUMN not_enough_basis_for_assessment
        SQL);
        $this->addSql(<<<'SQL'
            ALTER TABLE delivery_execution_scorings DROP COLUMN not_enough_basis_for_assessment_note
        SQL);
    }
}
