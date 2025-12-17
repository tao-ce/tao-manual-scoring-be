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
final class Version00000000000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Init database schema';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE deliveries (id VARCHAR(26) NOT NULL, scoring_project_id VARCHAR(26) DEFAULT NULL, tenant_id VARCHAR(26) DEFAULT NULL, tao_delivery_id VARCHAR(255) NOT NULL, tao_test_id VARCHAR(255) NOT NULL, test_title VARCHAR(255) DEFAULT NULL, test_qti_identifier VARCHAR(255) DEFAULT NULL, received_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6F07856854D9C0AC ON deliveries (tao_delivery_id)');
        $this->addSql('CREATE INDEX IDX_6F078568E90E7665 ON deliveries (scoring_project_id)');
        $this->addSql('CREATE INDEX IDX_6F0785689033212A ON deliveries (tenant_id)');
        $this->addSql('CREATE TABLE enrollments (id VARCHAR(26) NOT NULL, user_id VARCHAR(26) DEFAULT NULL, scoring_project_id VARCHAR(26) DEFAULT NULL, role VARCHAR(32) NOT NULL, assignment_criterion VARCHAR(255) DEFAULT NULL, status VARCHAR(255) DEFAULT \'active\' NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_CCD8C132A76ED395 ON enrollments (user_id)');
        $this->addSql('CREATE INDEX IDX_CCD8C132E90E7665 ON enrollments (scoring_project_id)');
        $this->addSql('CREATE TABLE item_attempts (id VARCHAR(26) NOT NULL, item_id VARCHAR(26) DEFAULT NULL, tao_delivery_execution_id VARCHAR(255) NOT NULL, tao_test_taker_id VARCHAR(255) NOT NULL, tao_test_taker_group_id VARCHAR(255) DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_D3CA2FAF126F525E ON item_attempts (item_id)');
        $this->addSql('CREATE TABLE items (id VARCHAR(26) NOT NULL, delivery_id VARCHAR(26) DEFAULT NULL, qti_identifier VARCHAR(255) NOT NULL, title VARCHAR(255) NOT NULL, category VARCHAR(255) DEFAULT NULL, discarded_categories TEXT DEFAULT NULL, order_number INT DEFAULT 0 NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_E11EE94D12136921 ON items (delivery_id)');
        $this->addSql('COMMENT ON COLUMN items.discarded_categories IS \'(DC2Type:simple_array)\'');
        $this->addSql('CREATE TABLE outcome_declarations (id VARCHAR(26) NOT NULL, item_id VARCHAR(26) DEFAULT NULL, qti_identifier VARCHAR(255) NOT NULL, interpretation TEXT DEFAULT NULL, long_interpretation TEXT DEFAULT NULL, minimum_value INT NOT NULL, maximum_value INT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_C261AF89126F525E ON outcome_declarations (item_id)');
        $this->addSql('CREATE TABLE refresh_tokens (uuid VARCHAR(64) NOT NULL, user_id VARCHAR(26) DEFAULT NULL, expired_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(uuid))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_9BACE7E1A76ED395 ON refresh_tokens (user_id)');
        $this->addSql('CREATE TABLE scoring_projects (id VARCHAR(26) NOT NULL, tenant_id VARCHAR(26) DEFAULT NULL, name VARCHAR(255) NOT NULL, start_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, end_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, assignment_strategy VARCHAR(255) NOT NULL, scoring_strategy VARCHAR(255) NOT NULL, scoring_strategy_config JSON DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_598F87F09033212A ON scoring_projects (tenant_id)');
        $this->addSql('CREATE TABLE scoring_violations (id VARCHAR(26) NOT NULL, reportee_id VARCHAR(26) NOT NULL, reporter_id VARCHAR(26) NOT NULL, item_id VARCHAR(26) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, description TEXT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_AA8E9FE22C0189D3 ON scoring_violations (reportee_id)');
        $this->addSql('CREATE INDEX IDX_AA8E9FE2E1CFE6F5 ON scoring_violations (reporter_id)');
        $this->addSql('CREATE INDEX IDX_AA8E9FE2126F525E ON scoring_violations (item_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_AA8E9FE22C0189D3126F525E ON scoring_violations (reportee_id, item_id)');
        $this->addSql('CREATE TABLE session_tokens (id VARCHAR(26) NOT NULL, user_id VARCHAR(26) DEFAULT NULL, data TEXT NOT NULL, errors TEXT DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_C5311BD7A76ED395 ON session_tokens (user_id)');
        $this->addSql('COMMENT ON COLUMN session_tokens.data IS \'(DC2Type:array)\'');
        $this->addSql('COMMENT ON COLUMN session_tokens.errors IS \'(DC2Type:array)\'');
        $this->addSql('CREATE TABLE task_scores (id VARCHAR(26) NOT NULL, outcome_declaration_id VARCHAR(26) DEFAULT NULL, task_id VARCHAR(26) DEFAULT NULL, value INT DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_3CF9B38D224687CE ON task_scores (outcome_declaration_id)');
        $this->addSql('CREATE INDEX IDX_3CF9B38D8DB60186 ON task_scores (task_id)');
        $this->addSql('CREATE TABLE tasks (id VARCHAR(26) NOT NULL, item_attempt_id VARCHAR(26) DEFAULT NULL, enrollment_id VARCHAR(26) DEFAULT NULL, status VARCHAR(255) NOT NULL, type VARCHAR(255) NOT NULL, source VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, scored_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, submitted_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, note VARCHAR(500) DEFAULT NULL, bookmarked BOOLEAN DEFAULT false NOT NULL, order_number INT DEFAULT 0 NOT NULL, highlights TEXT NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_50586597C209661 ON tasks (item_attempt_id)');
        $this->addSql('CREATE INDEX IDX_505865978F7DB25B ON tasks (enrollment_id)');
        $this->addSql('COMMENT ON COLUMN tasks.highlights IS \'(DC2Type:array)\'');
        $this->addSql('CREATE TABLE tenants (id VARCHAR(26) NOT NULL, tenant_id VARCHAR(255) NOT NULL, tao_host_name VARCHAR(255) DEFAULT NULL, audience VARCHAR(255) DEFAULT NULL, deployment_ids TEXT DEFAULT NULL, jwks_url VARCHAR(255) DEFAULT NULL, redirect_url VARCHAR(255) DEFAULT NULL, type VARCHAR(255) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('COMMENT ON COLUMN tenants.deployment_ids IS \'(DC2Type:simple_array)\'');
        $this->addSql('CREATE TABLE users (id VARCHAR(26) NOT NULL, tenant_id VARCHAR(26) NOT NULL, username VARCHAR(64) NOT NULL, password VARCHAR(255) NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, first_name VARCHAR(255) DEFAULT NULL, last_name VARCHAR(255) DEFAULT NULL, roles TEXT DEFAULT NULL, last_login_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE INDEX IDX_1483A5E99033212A ON users (tenant_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9F85E06779033212A ON users (username, tenant_id)');
        $this->addSql('COMMENT ON COLUMN users.roles IS \'(DC2Type:simple_array)\'');
        $this->addSql('COMMENT ON COLUMN users.last_login_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F078568E90E7665 FOREIGN KEY (scoring_project_id) REFERENCES scoring_projects (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE deliveries ADD CONSTRAINT FK_6F0785689033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE enrollments ADD CONSTRAINT FK_CCD8C132A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE enrollments ADD CONSTRAINT FK_CCD8C132E90E7665 FOREIGN KEY (scoring_project_id) REFERENCES scoring_projects (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE item_attempts ADD CONSTRAINT FK_D3CA2FAF126F525E FOREIGN KEY (item_id) REFERENCES items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE items ADD CONSTRAINT FK_E11EE94D12136921 FOREIGN KEY (delivery_id) REFERENCES deliveries (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE outcome_declarations ADD CONSTRAINT FK_C261AF89126F525E FOREIGN KEY (item_id) REFERENCES items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE refresh_tokens ADD CONSTRAINT FK_9BACE7E1A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_projects ADD CONSTRAINT FK_598F87F09033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE22C0189D3 FOREIGN KEY (reportee_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2E1CFE6F5 FOREIGN KEY (reporter_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE scoring_violations ADD CONSTRAINT FK_AA8E9FE2126F525E FOREIGN KEY (item_id) REFERENCES items (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE session_tokens ADD CONSTRAINT FK_C5311BD7A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE task_scores ADD CONSTRAINT FK_3CF9B38D224687CE FOREIGN KEY (outcome_declaration_id) REFERENCES outcome_declarations (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE task_scores ADD CONSTRAINT FK_3CF9B38D8DB60186 FOREIGN KEY (task_id) REFERENCES tasks (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597C209661 FOREIGN KEY (item_attempt_id) REFERENCES item_attempts (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_505865978F7DB25B FOREIGN KEY (enrollment_id) REFERENCES enrollments (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E99033212A FOREIGN KEY (tenant_id) REFERENCES tenants (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT FK_6F078568E90E7665');
        $this->addSql('ALTER TABLE deliveries DROP CONSTRAINT FK_6F0785689033212A');
        $this->addSql('ALTER TABLE enrollments DROP CONSTRAINT FK_CCD8C132A76ED395');
        $this->addSql('ALTER TABLE enrollments DROP CONSTRAINT FK_CCD8C132E90E7665');
        $this->addSql('ALTER TABLE item_attempts DROP CONSTRAINT FK_D3CA2FAF126F525E');
        $this->addSql('ALTER TABLE items DROP CONSTRAINT FK_E11EE94D12136921');
        $this->addSql('ALTER TABLE outcome_declarations DROP CONSTRAINT FK_C261AF89126F525E');
        $this->addSql('ALTER TABLE refresh_tokens DROP CONSTRAINT FK_9BACE7E1A76ED395');
        $this->addSql('ALTER TABLE scoring_projects DROP CONSTRAINT FK_598F87F09033212A');
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT FK_AA8E9FE22C0189D3');
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT FK_AA8E9FE2E1CFE6F5');
        $this->addSql('ALTER TABLE scoring_violations DROP CONSTRAINT FK_AA8E9FE2126F525E');
        $this->addSql('ALTER TABLE session_tokens DROP CONSTRAINT FK_C5311BD7A76ED395');
        $this->addSql('ALTER TABLE task_scores DROP CONSTRAINT FK_3CF9B38D224687CE');
        $this->addSql('ALTER TABLE task_scores DROP CONSTRAINT FK_3CF9B38D8DB60186');
        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT FK_50586597C209661');
        $this->addSql('ALTER TABLE tasks DROP CONSTRAINT FK_505865978F7DB25B');
        $this->addSql('ALTER TABLE users DROP CONSTRAINT FK_1483A5E99033212A');
        $this->addSql('DROP TABLE deliveries');
        $this->addSql('DROP TABLE enrollments');
        $this->addSql('DROP TABLE item_attempts');
        $this->addSql('DROP TABLE items');
        $this->addSql('DROP TABLE outcome_declarations');
        $this->addSql('DROP TABLE refresh_tokens');
        $this->addSql('DROP TABLE scoring_projects');
        $this->addSql('DROP TABLE scoring_violations');
        $this->addSql('DROP TABLE session_tokens');
        $this->addSql('DROP TABLE task_scores');
        $this->addSql('DROP TABLE tasks');
        $this->addSql('DROP TABLE tenants');
        $this->addSql('DROP TABLE users');
    }
}
