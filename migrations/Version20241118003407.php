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
final class Version20241118003407 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE INDEX item_attempt_tao_delivery_execution_id ON item_attempts (tao_delivery_execution_id)');
        $this->addSql('CREATE INDEX item_tao_delivery_id ON items (tao_delivery_id)');
        $this->addSql('CREATE INDEX item_tao_delivery_id_tenant_id ON items (tao_delivery_id, tenant_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX item_tao_delivery_id');
        $this->addSql('DROP INDEX item_tao_delivery_id_tenant_id');
        $this->addSql('DROP INDEX item_attempt_tao_delivery_execution_id');
    }
}
