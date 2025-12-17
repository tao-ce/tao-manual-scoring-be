<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;
use Ulid\Ulid;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20210421073250 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Changes ids of entities from int to string(26)';
    }

    public function up(Schema $schema): void
    {
        if (!$schema->hasTable('tenant')) {
            return;
        }

        if (Types::STRING === $schema->getTable('tenant')->getColumn('id')->getType()->getName()) {
            return;
        }

        $this->addSql('DROP SEQUENCE IF EXISTS scoring_violations_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS deliveries_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS items_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS scoring_projects_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS enrollments_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS outcome_declarations_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS tasks_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS users_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS tenant_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS item_attempts_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE IF EXISTS task_scores_id_seq CASCADE');

        $this->changeIdTypes($schema, 'VARCHAR(26)');
    }

    public function down(Schema $schema): void
    {
        if (!$schema->hasTable('tenant')) {
            return;
        }

        if (Types::INTEGER === $schema->getTable('tenant')->getColumn('id')->getType()->getName()) {
            return;
        }

        $this->addSql('CREATE SEQUENCE scoring_violations_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE deliveries_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE items_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE scoring_projects_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE enrollments_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE outcome_declarations_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE tasks_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE users_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE tenant_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE item_attempts_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE task_scores_id_seq INCREMENT BY 1 MINVALUE 1 START 1');

        $this->changeIdTypes($schema, 'int');
    }

    private function changeIdTypes(Schema $schema, string $type)
    {
        $tables = [
            'deliveries',
            'enrollments',
            'item_attempts',
            'items',
            'outcome_declarations',
            'scoring_projects',
            'scoring_violations',
            'task_scores',
            'tasks',
            'tenant',
            'users',
            'refresh_tokens',
        ];

        $setIds = [
            'refresh_tokens' => 1,
        ];

        $fkToRestore = [];

        foreach ($tables as $tableName) {
            $table = $schema->getTable($tableName);
            $foreignKeys = $table->getForeignKeys();

            foreach ($foreignKeys as $foreignKey) {
                $foreignColumns = $foreignKey->getForeignColumns();
                if ($foreignColumns === ['id']) {
                    $localColumns = $foreignKey->getLocalColumns();

                    $fkToRestore[] = [
                        'localTable' => $tableName,
                        'foreignTable' => $foreignKey->getForeignTableName(),
                        'localColumns' => $localColumns,
                        'foreignColumns' => $foreignColumns,
                    ];

                    $this->addSql(sprintf('ALTER TABLE %s DROP CONSTRAINT %s', $tableName, $foreignKey->getName()));
                }
            }

            if (!isset($setIds[$tableName])) {
                $this->addSql(sprintf('ALTER TABLE %s ALTER id DROP DEFAULT', $tableName));
            }
        }

        foreach ($tables as $table) {
            if (!isset($setIds[$table])) {
                $this->addSql(sprintf('ALTER TABLE %s ALTER id TYPE %s USING id::integer', $table, $type));
            }
        }

        foreach ($fkToRestore as $foreignKeys) {
            $this->addSql(sprintf(
                'ALTER TABLE %s ALTER %s DROP DEFAULT',
                $foreignKeys['localTable'],
                implode(',', $foreignKeys['localColumns'])
            ));
            $this->addSql(sprintf(
                'ALTER TABLE %s ALTER %s TYPE %s USING %s::integer',
                $foreignKeys['localTable'],
                implode(',', $foreignKeys['localColumns']),
                $type,
                implode(',', $foreignKeys['localColumns'])
            ));

            $newFKName = sprintf('fk_%s', (string)Ulid::generate(true));

            $this->addSql(sprintf(
                'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (%s) REFERENCES %s (%s) MATCH FULL',
                $foreignKeys['localTable'],
                $newFKName,
                implode(',', $foreignKeys['localColumns']),
                $foreignKeys['foreignTable'],
                implode(',', $foreignKeys['foreignColumns'])
            ));
        }
    }
}
