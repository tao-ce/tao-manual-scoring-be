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
final class Version20241010110643 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT fk_505865978f7db25b'); //to enrollment
        $this->addSql('ALTER TABLE session_tokens DROP CONSTRAINT fk_c5311bd7a76ed395'); //to user
        $this->addSql('ALTER TABLE enrollments DROP CONSTRAINT fk_ccd8c132a76ed395'); //to user
        $this->addSql('ALTER TABLE enrollments DROP CONSTRAINT fk_ccd8c132e90e7665'); //to scoring project
        $this->addSql('ALTER TABLE task_scores DROP CONSTRAINT fk_3cf9b38d8db60186'); //to task
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT fk_aa8e9fe22c0189d3'); //to user
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT fk_aa8e9fe2e1cfe6f5'); //to user
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT fk_aa8e9fe2126f525e'); //to item
        $this->addSql('ALTER TABLE refresh_tokens DROP CONSTRAINT fk_9bace7e1a76ed395'); //to user

        $this->addSql('DROP INDEX idx_c5311bd7a76ed395'); //session token index on user_id
        $this->addSql('ALTER TABLE session_tokens ALTER user_id TYPE VARCHAR(64)');
        $this->addSql('DROP INDEX idx_505865978f7db25b'); //enrollment id to task
        $this->addSql('ALTER TABLE session_tokens ADD tenant_id VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ADD user_id VARCHAR(64) DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ADD task_scores JSON DEFAULT \'[]\'');
        $this->addSql('ALTER TABLE tasks ADD session_token_id VARCHAR(26) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs

        $this->addSql('ALTER TABLE enrollments ADD CONSTRAINT fk_ccd8c132a76ed395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE enrollments ADD CONSTRAINT fk_ccd8c132e90e7665 FOREIGN KEY (scoring_project_id) REFERENCES scoring_projects (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE task_scores ADD CONSTRAINT fk_3cf9b38d8db60186 FOREIGN KEY (task_id) REFERENCES tasks (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT fk_aa8e9fe22c0189d3 FOREIGN KEY (reportee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT fk_aa8e9fe2e1cfe6f5 FOREIGN KEY (reporter_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT fk_aa8e9fe2126f525e FOREIGN KEY (item_id) REFERENCES items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE refresh_tokens ADD CONSTRAINT fk_9bace7e1a76ed395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('ALTER TABLE tasks DROP user_id');
        $this->addSql('ALTER TABLE tasks DROP task_scores');
        $this->addSql('ALTER TABLE tasks DROP session_token_id');

        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT fk_505865978f7db25b FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_505865978f7db25b ON tasks (enrollment_id)');

        $this->addSql('ALTER TABLE session_tokens ALTER user_id DROP NOT NULL');
        $this->addSql('ALTER TABLE session_tokens ALTER user_id TYPE VARCHAR(26)');
        $this->addSql('ALTER TABLE session_tokens DROP tenant_id');

        $this->addSql('ALTER TABLE session_tokens ADD CONSTRAINT fk_c5311bd7a76ed395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_c5311bd7a76ed395 ON session_tokens (user_id)');
    }
}
