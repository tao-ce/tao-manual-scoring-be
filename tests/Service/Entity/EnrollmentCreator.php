<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\User;
use App\Domain\ValueObject\EnrollmentRole;
use ReflectionException;

class EnrollmentCreator extends AbstractEntityCreator
{
    public const DEFAULT_CRITERION = 'criterion';
    public const DEFAULT_ROLE = 'scorer';

    /**
     * @throws ReflectionException
     */
    public function enrollUser(
        User $user,
        ScoringProject $scoringProject,
        ?string $assignmentCriterion = self::DEFAULT_CRITERION,
        string $role = self::DEFAULT_ROLE
    ): Enrollment {
        $enrollment = new Enrollment(
            EnrollmentRole::fromString($role),
            $assignmentCriterion,
            $user,
            $scoringProject
        );

        $this->setId($enrollment);

        $this->entityManager->persist($enrollment);
        $this->entityManager->flush();

        return $enrollment;
    }
}
