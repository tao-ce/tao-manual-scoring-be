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
final class Version20230816143918 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add index on item_attempts.tao_delivery_execution_id';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX IDX_D3CA2FAF126F526E ON item_attempts (tao_delivery_execution_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX IDX_D3CA2FAF126F526E');
    }
}
