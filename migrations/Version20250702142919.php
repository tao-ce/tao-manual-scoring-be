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
final class Version20250702142919 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creating index on taoTestTakerId field of table item_attempts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE index IF NOT EXISTS item_attempts_tao_test_taker_id ON item_attempts (tao_test_taker_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IF EXISTS item_attempts_tao_test_taker_id');
    }
}
