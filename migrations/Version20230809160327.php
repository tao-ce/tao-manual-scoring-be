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
final class Version20230809160327 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT fk_6f0785689033212a');
        $this->addSql('ALTER TABLE deliveries ALTER COLUMN tenant_id TYPE VARCHAR(255), ALTER COLUMN tenant_id SET NOT NULL');

        $this->addSql('ALTER TABLE scoring_projects DROP CONSTRAINT fk_598f87f09033212a');
        $this->addSql('ALTER TABLE scoring_projects ALTER COLUMN tenant_id TYPE VARCHAR(255), ALTER COLUMN tenant_id SET NOT NULL');

        $this->addSql('ALTER TABLE users DROP CONSTRAINT fk_1483a5e99033212a');
        $this->addSql('ALTER TABLE users ALTER COLUMN tenant_id TYPE VARCHAR(255), ALTER COLUMN tenant_id SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785689033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_projects ADD CONSTRAINT FK_598F87F09033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E99033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

    }
}
