<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20200918095040 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Have one category as main and the remaining ones as discarded';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->getTable('items')->hasColumn('category')) {
            return;
        }

        // add new fields
        $this->addSql('ALTER TABLE items ADD COLUMN category VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE items ADD COLUMN discarded_categories TEXT');


        // arrange existing categories according to business logic
        $updateSql = <<<SQL
UPDATE items i 
SET  category = (SELECT unnest(string_to_array(i.categories::text, ',')) AS category ORDER BY category LIMIT 1),
     discarded_categories = (
         SELECT string_agg(exploded_categs.categ::text, ',')
         FROM ( SELECT UNNEST(string_to_array(i.categories::text, ',')) AS categ ORDER BY categ OFFSET 1) AS exploded_categs
     )
SQL;
        $this->addSql($updateSql);

        // remove old column
        $this->addSql('ALTER TABLE items DROP categories');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        if ($schema->getTable('items')->hasColumn('categories')) {
            return;
        }

        $this->addSql('ALTER TABLE items RENAME COLUMN discarded_categories TO categories');
        $this->addSql("UPDATE items i SET categories = concat_ws(',', i.category, i.categories)");
        $this->addSql('ALTER TABLE items DROP category');
    }
}
