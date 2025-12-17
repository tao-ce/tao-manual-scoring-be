<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Domain\Entity\Enrollment;
use App\Domain\ValueObject\EnrollmentStatus;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20210303092514 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add status property to the Enrollment entity';
    }

    public function up(Schema $schema): void
    {
        if ($schema->getTable('enrollments')->hasColumn('status')) {
            return;
        }

        $this->addSql(
            sprintf(
                'ALTER TABLE enrollments ADD status VARCHAR(255) DEFAULT \'%s\'',
                EnrollmentStatus::STATUS_ACTIVE
            )
        );
    }

    public function down(Schema $schema): void
    {
        if (!$schema->getTable('enrollments')->hasColumn('status')) {
            return;
        }

        $this->addSql('ALTER TABLE enrollments DROP IF EXISTS status');
    }
}
