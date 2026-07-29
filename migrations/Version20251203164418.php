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
final class Version20251203164418 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add appeal flag for tasks and delivery_execution_scorings and update constrain index.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tasks ADD appeal BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE delivery_execution_scorings ADD appeal BOOLEAN DEFAULT false NOT NULL');
        $this->addSql(
            'DROP INDEX IF EXISTS user_id_tao_delivery_execution_id_idx'
        );
        $this->addSql(
            'CREATE UNIQUE INDEX user_id_tao_delivery_execution_id_appeal_idx
             ON delivery_execution_scorings (user_id, tao_delivery_execution_id, appeal)'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tasks DROP appeal');
        $this->addSql('ALTER TABLE delivery_execution_scorings DROP appeal');
        $this->addSql(
            'DROP INDEX IF EXISTS user_id_tao_delivery_execution_id_appeal_idx'
        );
        $this->addSql(
            'CREATE UNIQUE INDEX user_id_tao_delivery_execution_id_idx
             ON delivery_execution_scorings (user_id, tao_delivery_execution_id)'
        );
    }
}
