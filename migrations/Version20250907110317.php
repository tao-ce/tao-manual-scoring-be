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
final class Version20250907110317 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Initiate new table and indexes for TestAttempt entity';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE TABLE test_attempts (
            id VARCHAR(26) NOT NULL,
            test_id VARCHAR(26) DEFAULT NULL,
            attempt INT DEFAULT 1 NOT NULL,
            current BOOLEAN DEFAULT true NOT NULL,
            tao_delivery_execution_id VARCHAR(255) NOT NULL,
            tao_test_taker_id VARCHAR(255) NOT NULL,
            PRIMARY KEY(id)
        )'
        );
        $this->addSql('CREATE INDEX IDX_2AA4EC321E5D0459 ON test_attempts (test_id)');
        $this->addSql('CREATE INDEX test_attempt_tao_delivery_execution_id ON test_attempts (tao_delivery_execution_id)');
        $this->addSql('CREATE UNIQUE INDEX tao_delivery_execution_id_test_attempt_idx ON test_attempts (tao_delivery_execution_id, test_id, attempt)');
        $this->addSql('CREATE UNIQUE INDEX tao_delivery_execution_id_test_current_partial_idx ON test_attempts (tao_delivery_execution_id, test_id, current) WHERE (current = true)');
        $this->addSql('ALTER TABLE test_attempts ADD CONSTRAINT FK_2AA4EC321E5D0459 FOREIGN KEY (test_id) REFERENCES tests (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE test_attempts DROP CONSTRAINT FK_2AA4EC321E5D0459');
        $this->addSql('DROP TABLE test_attempts');
    }
}
