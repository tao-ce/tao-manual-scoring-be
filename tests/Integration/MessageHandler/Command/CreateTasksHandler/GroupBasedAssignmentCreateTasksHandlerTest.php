<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command\CreateTasksHandler;

use App\Service\ItemAttempt\TestTakerGroupNameGenerator;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use ReflectionException;

class GroupBasedAssignmentCreateTasksHandlerTest extends AbstractCreateTasksHandlerTest
{
    private const TEST_TAKER_GROUP_1 = 'test-taker-group-1';
    private const TEST_TAKER_GROUP_2 = 'test-taker-group-2';

    private TestTakerGroupNameGenerator $groupNameGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupNameGenerator = static::getContainer()->get(TestTakerGroupNameGenerator::class);
    }

    /**
     * @dataProvider assignmentDataProvider
     * @throws ReflectionException
     */
    public function testItCreatesTasks(string $scoringProjectRef, string $deliveryRef): void
    {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttempts = 2;
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup(
            $delivery,
            $numItemAttempts,
            self::TEST_TAKER_GROUP_1
        );

        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::TEST_TAKER_GROUP_1
        );

        $enrollment2 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            self::TEST_TAKER_GROUP_2
        );

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);

        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        // All tasks assigned to the eligible enrollments and none to other
        self::assertSame($numItemAttempts, $this->countTasksByEnrollment($enrollment1));
        self::assertSame(0, $this->countTasksByEnrollment($enrollment2));
    }

    /**
     * @dataProvider assignmentDataProvider
     */
    public function testItCreatesTasksOnMissingScoringGroupInItemAttempt(
        string $scoringProjectRef,
        string $deliveryRef
    ): void {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttempts = 2;
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup($delivery, $numItemAttempts);

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);

        $tasks = $this->findAllTasksInDb();
        self::assertCount($numItemAttempts, $tasks);

        // Ensure task stay unassigned and item attempts has auto-generated group name.
        foreach ($tasks as $task) {
            self::assertNull($task->getEnrollment());
            self::assertSame(
                $task->getItemAttempt()->getTaoTestTakerGroupId(),
                $this->groupNameGenerator->generateAssigmentCriterion($task->getItemAttempt())
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testItBalancesTasksProperlyOnSingleScoringStrategy(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $numItemAttemptsToCreate = 20;

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        // Create the first portion of item attempts and enroll eligible user
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup(
            $delivery,
            $numItemAttemptsToCreate,
            self::TEST_TAKER_GROUP_1
        );
        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::TEST_TAKER_GROUP_1
        );
        $enrollment2 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            self::TEST_TAKER_GROUP_1
        );

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);

        $expectedNumTasksPerEnrollment = $numItemAttemptsToCreate / 2;

        self::assertCount($numItemAttemptsToCreate, $this->findAllTasksInDb());
        self::assertSame($expectedNumTasksPerEnrollment, $this->countTasksByEnrollment($enrollment1));
        self::assertSame($expectedNumTasksPerEnrollment, $this->countTasksByEnrollment($enrollment2));
    }

    /**
     * @throws ReflectionException
     */
    public function testItBalancesTasksProperlyOnReadBehindScoringStrategy(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_4_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttemptsToCreate = 20;

        // Create the first portion of item attempts and enroll eligible users
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup(
            $delivery,
            $numItemAttemptsToCreate,
            self::TEST_TAKER_GROUP_1
        );

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);

        $user1ScorerEnrollment = $this->enrollmentCreator->enrollUser(
            $user1,
            $scoringProject,
            self::TEST_TAKER_GROUP_1,
            'scorer'
        );
        $user2ScorerEnrollment = $this->enrollmentCreator->enrollUser(
            $user2,
            $scoringProject,
            self::TEST_TAKER_GROUP_1,
            'scorer'
        );
        $user1ReviewerEnrollment = $this->enrollmentCreator->enrollUser(
            $user1,
            $scoringProject,
            self::TEST_TAKER_GROUP_1,
            'reviewer'
        );
        $user2ReviewerEnrollment = $this->enrollmentCreator->enrollUser(
            $user2,
            $scoringProject,
            self::TEST_TAKER_GROUP_1,
            'reviewer'
        );

        $user1NumTasksInitially = 5;
        $user2NumTasksInitially = 15;

        // Initially each user will have different number of review tasks. It should not affect scoring task balancing
        $separateItemAttempt = $this->itemAttemptCreator->createItemAttemptWithTestTakerGroup($delivery);
        $this->taskCreator->createReviewTasks($user1NumTasksInitially, $separateItemAttempt, $user1ReviewerEnrollment);
        $this->taskCreator->createReviewTasks($user2NumTasksInitially, $separateItemAttempt, $user2ReviewerEnrollment);

        // Review tasks are exist, but no scoring tasks created yet
        self::assertCount($user1NumTasksInitially + $user2NumTasksInitially, $this->findAllTasksInDb());
        self::assertEmpty($this->countTasksByEnrollment($user1ScorerEnrollment));
        self::assertEmpty($this->countTasksByEnrollment($user2ScorerEnrollment));

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);

        // Scorers should get equal amount of tasks, independent on the number of the review tasks they have
        $expectedNumTasksPerEnrollment = $numItemAttemptsToCreate / 2;
        $expectedNumTasksTotalInDb = $numItemAttemptsToCreate + $user1NumTasksInitially + $user2NumTasksInitially;

        self::assertCount($expectedNumTasksTotalInDb, $this->findAllTasksInDb());
        self::assertSame($expectedNumTasksPerEnrollment, $this->countTasksByEnrollment($user1ScorerEnrollment));
        self::assertSame($expectedNumTasksPerEnrollment, $this->countTasksByEnrollment($user2ScorerEnrollment));
    }

    /**
     * @dataProvider assignmentDataProvider
     * @throws ReflectionException
     */
    public function testItDoesNotCreateTaskDuplicatesForTheSameItemAttempts(
        string $scoringProjectRef,
        string $deliveryRef
    ): void {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttempts = 2;
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithTestTakerGroup(
            $delivery,
            $numItemAttempts,
            self::TEST_TAKER_GROUP_1
        );

        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::TEST_TAKER_GROUP_1
        );

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);
        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        // Try to duplicate the command and ensure there are no new tasks are created
        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);
        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        self::assertSame($numItemAttempts, $this->countTasksByEnrollment($enrollment1));
    }

    public function assignmentDataProvider(): array
    {
        return [
            'single-scoring-strategy' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF,
                DeliveriesFixture::T1_DELIVERY_1_REF,
            ],
            'read-behind-scoring-strategy' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_4_REF,
                DeliveriesFixture::T1_DELIVERY_1_REF,
            ],
        ];
    }
}
