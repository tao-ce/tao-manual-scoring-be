<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\Enrollment;

use App\Domain\Entity\Enrollment;
use App\Domain\ValueObject\EnrollmentRole;
use App\Tests\Fixtures\Fixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Creates 7 Enrollments.
 *
 * Tenant 1:
 *  - User 1 can score Items with CATEGORY_1 and CATEGORY_3 in Scoring Project 1
 *  - User 2 can score Items with CATEGORY_1 and CATEGORY_3 in Scoring Project 1
 *  - User 3 can review Items with CATEGORY_2 in Scoring Project 1
 *  - User 4 can review Items with CATEGORY_2 in Scoring Project 1
 *
 * Tenant 2:
 *  - User 1 can score Items with CATEGORY_4 in Scoring Project 1
 *  - User 2 can review Items with CATEGORY_4 in Scoring Project 1
 */
class EnrollmentsFixture extends Fixture implements DependentFixtureInterface
{
    use FixtureReferenceResolverTrait;

    public const ASSIGNMENT_CRITERION_1 = 'x-tao-scoring-assignmentCriterion_1';
    public const ASSIGNMENT_CRITERION_2 = 'x-tao-scoring-assignmentCriterion_2';
    public const ASSIGNMENT_CRITERION_3 = 'x-tao-scoring-assignmentCriterion_3';
    public const ASSIGNMENT_CRITERION_4 = 'x-tao-scoring-assignmentCriterion_4';

    private const ROLE_SCORER = 'scorer';
    private const ROLE_REVIEWER = 'reviewer';

    // Tenant 1

    // Role: scorer; Assignment criterion: 1
    public const T1_U1_SP1_ENROLLMENT_1_REF = 't1-u1-sp1-enrollment-1';
    // Role: scorer; Assignment criterion: 3
    public const T1_U1_SP1_ENROLLMENT_2_REF = 't1-u1-sp1-enrollment-2';
    // Role: reviewer; Assignment criterion: 1
    public const T1_U2_SP1_ENROLLMENT_1_REF = 't1-u2-sp1-enrollment-1';
    // Role: reviewer; Assignment criterion: 3
    public const T1_U2_SP1_ENROLLMENT_2_REF = 't1-u2-sp1-enrollment-2';

    // Role: scorer; Assignment criterion: 2
    public const T1_U3_SP1_ENROLLMENT_1_REF = 't1-u3-sp1-enrollment-1';
    // Role: reviewer; Assignment criterion: 2
    public const T1_U4_SP1_ENROLLMENT_1_REF = 't1-u4-sp1-enrollment-1';

    // Tenant 2

    // Role: scorer; Assignment criterion: 4
    public const T2_U1_SP1_ENROLLMENT_1_REF = 't2-u1-sp1-enrollment-1';
    // Role: reviewer; Assignment criterion: 4
    public const T2_U2_SP1_ENROLLMENT_1_REF = 't2-u2-sp1-enrollment-1';

    public function getDependencies(): array
    {
        return [
            WorkflowUsersFixture::class,
            ScoringProjectsFixture::class,
        ];
    }

    /**
     * @throws ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        foreach ($this->getEnrollmentsData() as $enrollmentReference => $data) {
            [$userReference, $scoringProjectReference, $role, $assignmentCriterion] = $data;

            $user = $this->getUserByReference($userReference);
            $scoringProject = $this->getScoringProjectByReference($scoringProjectReference);

            $enrollment = new Enrollment(
                EnrollmentRole::fromString($role),
                $assignmentCriterion,
                $user,
                $scoringProject
            );

            $this->setId($enrollment, $enrollmentReference);

            $manager->persist($enrollment);
            $this->setReference($enrollmentReference, $enrollment);
        }

        $manager->flush();
    }

    private function getEnrollmentsData(): array
    {
        return [
            // Tenant 1
            self::T1_U1_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::ASSIGNMENT_CRITERION_1,
            ],
            self::T1_U1_SP1_ENROLLMENT_2_REF => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::ASSIGNMENT_CRITERION_3,
            ],
            self::T1_U2_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T1_USER_2_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_REVIEWER,
                self::ASSIGNMENT_CRITERION_1,
            ],
            self::T1_U2_SP1_ENROLLMENT_2_REF => [
                WorkflowUsersFixture::T1_USER_2_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_REVIEWER,
                self::ASSIGNMENT_CRITERION_3,
            ],
            self::T1_U3_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T1_USER_3_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::ASSIGNMENT_CRITERION_2,
            ],
            self::T1_U4_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T1_USER_4_REF,
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                self::ROLE_REVIEWER,
                self::ASSIGNMENT_CRITERION_2,
            ],
            // Tenant 2
            self::T2_U1_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T2_USER_1_REF,
                ScoringProjectsFixture::T2_SCORING_PROJECT_1_REF,
                self::ROLE_SCORER,
                self::ASSIGNMENT_CRITERION_4,
            ],
            self::T2_U2_SP1_ENROLLMENT_1_REF => [
                WorkflowUsersFixture::T2_USER_2_REF,
                ScoringProjectsFixture::T2_SCORING_PROJECT_1_REF,
                self::ROLE_REVIEWER,
                self::ASSIGNMENT_CRITERION_4,
            ],
        ];
    }
}
