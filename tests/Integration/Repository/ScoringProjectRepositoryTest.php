<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Repository\ScoringProjectRepository;
use App\Repository\UserRepository;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ScoringProjectRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private EnrollmentCreator $enrollmentCreator;

    private UserRepository $userRepository;
    private ScoringProjectRepository $subject;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->setUpDatabase($kernel);

        $this->enrollmentCreator = self::getContainer()->get(EnrollmentCreator::class);
        $this->userRepository = self::getContainer()->get(UserRepository::class);
        $this->subject = self::getContainer()->get(ScoringProjectRepository::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @throws ReflectionException
     */
    public function testFindAllUserEnrolledInForSuccess(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T2_USER_1_REF);

        $scoringProjectRefs = [
            ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
            ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF,
            ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF,
            ScoringProjectsFixture::T1_SCORING_PROJECT_4_REF,
        ];

        foreach ($scoringProjectRefs as $scoringProjectRef) {
            $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
            $this->enrollmentCreator->enrollUser($user, $scoringProject);
        }

        $scoringProjectsFound = $this->subject->findAllUserEnrolledIn($user);

        self::assertCount(count($scoringProjectRefs), $scoringProjectsFound);
    }

    public function testFindByName(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $scoringProjectsFound = $this->subject->findByName($scoringProject->getName());

        self::assertSame(
            $scoringProject->getId(),
            $scoringProjectsFound->getId()
        );
    }
}
