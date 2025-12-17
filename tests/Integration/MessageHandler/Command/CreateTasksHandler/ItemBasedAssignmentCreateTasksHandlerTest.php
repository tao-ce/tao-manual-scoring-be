<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command\CreateTasksHandler;

use App\Service\Item\CategoryNameGenerator;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use ReflectionException;

class ItemBasedAssignmentCreateTasksHandlerTest extends AbstractCreateTasksHandlerTest
{
    private const ITEM_CATEGORY_1 = 'item-category-1';
    private const ITEM_CATEGORY_2 = 'item-category-2';
    
    /** @var CategoryNameGenerator */
    private $categoryNameGenerator;
    
    protected function setUp(): void
    {
        parent::setUp();
        
        $this->categoryNameGenerator = static::getContainer()->get(CategoryNameGenerator::class);
    }

    /**
     * @dataProvider assignmentDataProvider
     * @throws ReflectionException
     */
    public function testItCanCreateTask(string $scoringProjectRef, string $deliveryRef): void
    {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttempts = 2;
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory(
            $delivery,
            $numItemAttempts,
            self::ITEM_CATEGORY_1
        );

        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::ITEM_CATEGORY_1
        );

        $enrollment2 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            self::ITEM_CATEGORY_2
        );

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);

        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        // All tasks assigned to the eligible enrollment and none to other
        self::assertSame($numItemAttempts, $this->countTasksByEnrollment($enrollment1));
        self::assertSame(0, $this->countTasksByEnrollment($enrollment2));
    }

    /**
     * @dataProvider assignmentDataProvider
     * @throws ReflectionException
     */
    public function testItBalancesTasksProperlyOnSingleScoringStrategy(
        string $scoringProjectRef,
        string $deliveryRef
    ): void {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);

        $numItemAttemptsToCreate = 20;

        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        // Create the first portion of item attempts and enroll eligible user
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory(
            $delivery,
            $numItemAttemptsToCreate,
            self::ITEM_CATEGORY_1
        );
        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::ITEM_CATEGORY_1
        );
        $enrollment2 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            self::ITEM_CATEGORY_1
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
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $numItemAttemptsToCreate = 20;

        // Create the first portion of item attempts and enroll eligible users
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory(
            $delivery,
            $numItemAttemptsToCreate,
            self::ITEM_CATEGORY_1
        );

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);

        $user1ScorerEnrollment = $this->enrollmentCreator->enrollUser(
            $user1,
            $scoringProject,
            self::ITEM_CATEGORY_1,
            'scorer'
        );
        $user2ScorerEnrollment = $this->enrollmentCreator->enrollUser(
            $user2,
            $scoringProject,
            self::ITEM_CATEGORY_1,
            'scorer'
        );
        $user1ReviewerEnrollment = $this->enrollmentCreator->enrollUser(
            $user1,
            $scoringProject,
            self::ITEM_CATEGORY_1,
            'reviewer'
        );
        $user2ReviewerEnrollment = $this->enrollmentCreator->enrollUser(
            $user2,
            $scoringProject,
            self::ITEM_CATEGORY_1,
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
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory(
            $delivery,
            $numItemAttempts,
            self::ITEM_CATEGORY_1
        );

        $enrollment1 = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            self::ITEM_CATEGORY_1
        );

        self::assertEmpty($this->findAllTasksInDb());

        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);
        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        // Try to duplicate the command and ensure there are no new tasks are created
        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);
        self::assertCount($numItemAttempts, $this->findAllTasksInDb());

        self::assertSame($numItemAttempts, $this->countTasksByEnrollment($enrollment1));
    }

    /**
     * @dataProvider assignmentDataProvider
     */
    public function testItCreatesTasksOnMissingCategoryInItem(
        string $scoringProjectRef,
        string $deliveryRef
    ): void {
        $scoringProject = $this->getScoringProjectByReference($scoringProjectRef);
        $delivery = $this->getDeliveryByReference($deliveryRef);
        
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);
        
        $numItemAttempts = 2;
        $itemAttempts = $this->itemAttemptCreator->createItemAttemptsWithItemCategory($delivery, $numItemAttempts);
        
        self::assertEmpty($this->findAllTasksInDb());
        
        $this->fireCommand($scoringProject->getTenantId(), $delivery->getId(), $itemAttempts);
        
        $tasks = $this->findAllTasksInDb();
        self::assertCount($numItemAttempts, $tasks);
        
        // Ensure task stay unassigned and items have auto-generated category name
        foreach ($tasks as $task) {
            self::assertNull($task->getEnrollment());
            self::assertSame(
                $task->getItemAttempt()->getItem()->getCategory(),
                $this->categoryNameGenerator->generateAssigmentCriterion($task->getItemAttempt())
            );
        }
    }

    public function assignmentDataProvider(): array
    {
        return [
            'single-item-based' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF,
                DeliveriesFixture::T1_DELIVERY_1_REF,
            ],
            'read-behind-item-based' => [
                ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF,
                DeliveriesFixture::T1_DELIVERY_1_REF,
            ],
        ];
    }


}
