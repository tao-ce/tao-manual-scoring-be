<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Collection\EnrollmentCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\EnrollmentRole;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Factory\WorkProgressFactory;
use App\Model\WorkProgressPerTaskType;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\ScoringViolationCreator;
use App\Tests\Service\Entity\SerialIdGenerator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use InvalidArgumentException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TaskRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private TaskCreator $taskCreator;
    private ScoringViolationCreator $scoringViolationCreator;
    private EnrollmentCreator $enrollmentCreator;
    private string $tenant1;
    private string $tenant2;
    private TaskRepository $subject;
    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private DeliveryToScoringProjectLinker $deliveryLinker;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->taskCreator->setIdGenerator(new SerialIdGenerator(2));
        $this->scoringViolationCreator = static::getContainer()->get(ScoringViolationCreator::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->itemCreator = static::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->tenant1 = 'tenant-1';
        $this->tenant2 = 'tenant-2';

        $this->subject = static::getContainer()->get(TaskRepository::class);
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindTaskById(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $foundTask = $this->subject->findById($task->getId(), $itemAttempt->getItem()->getDelivery()->getTenantId());
        self::assertSame($task->getId(), $foundTask->getId());
    }

    public function testItThrowsExceptionIfTaskCannotBeFoundById(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $this->subject->findById(new TaskId('999'), $this->tenant1);
    }

    /**
     * @throws ReflectionException
     */
    public function testItThrowsExceptionIfTaskCannotBeFoundByIdWithWrongTenant(): void
    {
        $this->expectException(TaskNotFoundException::class);

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $this->subject->findById($task->getId(), $this->tenant2);
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindReviewTaskForItemAttempt(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'review', $enrollment);
        $foundTask = $this->subject->findReviewTaskForItemAttempt($itemAttempt);
        self::assertSame($task->getId(), $foundTask->getId());
    }

    public function testItThrowsExceptionIfReviewTaskCannotBeFoundForItemAttempt(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $this->subject->findReviewTaskForItemAttempt($this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF));
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindTaskAssignedToUser(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring', $enrollment);

        $foundTask = $this->subject->findTaskAssignedToUser($task->getId(), $user);
        self::assertSame($task->getId(), $foundTask->getId());
    }

    public function testItThrowsExceptionIfTaskAssignedToUserCannotBeFound(): void
    {
        $this->expectException(TaskNotFoundException::class);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $this->subject->findTaskAssignedToUser(new TaskId('1'), $user);
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testItReturnsAssigneeTasksWithTheSameType(): void
    {
        $criterion = 'criterion';

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, $criterion);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $criterion);

        // Note: these are 'scoring' tasks
        $expectedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment)
        );

        // submitted tasks should not be part of the result
        $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

        // other type of tasks should not be part of the result
        $this->taskCreator->createRandomNumberOfUnscoredReviewTasks($itemAttempt, $enrollment);

        $expectedResult = [];
        foreach ($expectedTasks as $task) {
            $expectedResult[$task->getId()->asString()] = $task->getStatus();
        }

        $queriedTasks = $this->subject->getAssigneeTasks($expectedTasks[key($expectedTasks)], $user);

        self::assertCount(count($expectedTasks), $queriedTasks);

        foreach ($queriedTasks as $id => $task) {
            self::assertSame($expectedResult[$id], $task->getStatus());
        }
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testItReturnsAssigneeTasksWithTheSameTypeAndUserLti(): void
    {
        $criterion = 'criterion';

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, $criterion);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $criterion);

        // Note: these are 'scoring' tasks
        $expectedTasks = array_merge(
            $this->taskCreator->createRandomNumberOfUnscoredScoringTasks($itemAttempt, $enrollment),
            $this->taskCreator->createRandomNumberOfScoredScoringTasks($itemAttempt, $enrollment)
        );

        // submitted tasks should not be part of the result
        $this->taskCreator->createRandomNumberOfSubmittedScoringTasks($itemAttempt, $enrollment);

        // other type of tasks should not be part of the result
        $this->taskCreator->createRandomNumberOfUnscoredReviewTasks($itemAttempt, $enrollment);

        $expectedResult = [];
        foreach ($expectedTasks as $task) {
            $expectedResult[$task->getId()->asString()] = $task->getStatus();
        }

        $queriedTasks = $this->subject->getAssigneeTasksWithUserLti($expectedTasks[key($expectedTasks)], $user);

        self::assertCount(count($expectedTasks), $queriedTasks);

        foreach ($queriedTasks as $id => $task) {
            self::assertSame($expectedResult[$id], $task->getStatus());
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testFindLinkedTasks(): void
    {
        $criterion = 'criterion';

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, $criterion);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $criterion);

        $scoringTasks = $this->taskCreator->createTasks(1, $itemAttempt, 'scoring', $enrollment, 'scored');
        $reviewTasks = $this->taskCreator->createTasks(1, $itemAttempt, 'review', $enrollment, 'scored');
        $linkedTasks = $this->subject->findLinkedTasks($scoringTasks[0]);

        self::assertCount(1, $linkedTasks);
        self::assertSame($reviewTasks[0]->getId(), $linkedTasks[0]->getId());
    }

    /**
     * @throws ReflectionException
     */
    public function testItGeneratesDeliveryProgressByUserAccordingly(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $category = 'category';

        $enrollment1 = $this->enrollmentCreator->enrollUser($user1, $scoringProject, $category);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject, $category);
        $itemAttempt1 = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery1, $category);
        $itemAttempt2 = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery2, $category);

        // D1U1
        $this->taskCreator->createScoringTasks(6, $itemAttempt1, $enrollment1);
        $this->taskCreator->createScoringTasks(4, $itemAttempt1, $enrollment1, 'scored');
        $this->taskCreator->createScoringTasks(2, $itemAttempt1, $enrollment1, 'submitted');
        $this->taskCreator->createReviewTasks(3, $itemAttempt1, $enrollment1);
        $this->taskCreator->createReviewTasks(2, $itemAttempt1, $enrollment1, 'scored');
        $this->taskCreator->createReviewTasks(1, $itemAttempt1, $enrollment1, 'submitted');

        // D2U2
        $this->taskCreator->createScoringTasks(3, $itemAttempt2, $enrollment2);
        $this->taskCreator->createScoringTasks(3, $itemAttempt2, $enrollment2, 'scored');
        $this->taskCreator->createScoringTasks(0, $itemAttempt2, $enrollment2, 'submitted');
        $this->taskCreator->createReviewTasks(2, $itemAttempt2, $enrollment2);
        $this->taskCreator->createReviewTasks(2, $itemAttempt2, $enrollment2, 'scored');
        $this->taskCreator->createReviewTasks(0, $itemAttempt2, $enrollment2, 'submitted');

        $workProgress = $this->subject->deliveryProgressByUser($delivery1, $user1);
        $expectedWorkProgress = new WorkProgressPerTaskType();
        $expectedWorkProgress->add('scoring', WorkProgressFactory::create(6, 4, 2, 0));
        $expectedWorkProgress->add('review', WorkProgressFactory::create(3, 2, 1, 0));

        self::assertEquals($expectedWorkProgress, $workProgress);

        $workProgress = $this->subject->deliveryProgressByUser($delivery2, $user2);
        $expectedWorkProgress = new WorkProgressPerTaskType();
        $expectedWorkProgress->add('scoring', WorkProgressFactory::create(3, 3, 0, 0));
        $expectedWorkProgress->add('review', WorkProgressFactory::create(2, 2, 0, 0));

        self::assertEquals($expectedWorkProgress, $workProgress);

        // Note: user2 has tasks only in delivery2
        $workProgress = $this->subject->deliveryProgressByUser($delivery1, $user2);
        self::assertEquals(new WorkProgressPerTaskType(), $workProgress);
    }

    /**
     * @dataProvider taskStatusesDataProvider
     * @throws RandomException
     * @throws ReflectionException
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function testItCanCountTasksByUserAndItem(array $statuses): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $category = 'category';

        $enrollment1 = $this->enrollmentCreator->enrollUser($user1, $scoringProject, $category);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject, $category);
        $item1 = $this->itemCreator->createItem($delivery1, $category);
        $item2 = $this->itemCreator->createItem($delivery2, $category);
        $itemAttempt1 = $this->itemAttemptCreator->createItemAttempt($item1);
        $itemAttempt2 = $this->itemAttemptCreator->createItemAttempt($item2);

        $testData = [
            'user1-item1' => [
                $user1,
                $item1,
                $this->taskCreator->createTasksOfEachStatus(random_int(1, 10), $itemAttempt1, $enrollment1),
            ],
            'user1-item2' => [
                $user1,
                $item2,
                $this->taskCreator->createTasksOfEachStatus(random_int(1, 10), $itemAttempt2, $enrollment1),
            ],
            'user2-item1' => [
                $user2,
                $item1,
                $this->taskCreator->createTasksOfEachStatus(random_int(1, 10), $itemAttempt1, $enrollment2),
            ],
            'user2-item2' => [
                $user2,
                $item2,
                $this->taskCreator->createTasksOfEachStatus(random_int(1, 10), $itemAttempt2, $enrollment2),
            ],
        ];

        foreach ($testData as $msg => [$user, $item, $tasks]) {
            $expectedNumTasks = $this->countTasksHavingOneOfStatuses($tasks, $statuses);
            $actualNumTasks = $this->subject->countByUserAndItem($user, $item, ...$statuses);
            self::assertSame($expectedNumTasks, $actualNumTasks, $msg);
        }
    }

    /**
     * @throws ReflectionException
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCountByUserAndItemAndBookmarked(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $category = 'category';

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $category);
        $item = $this->itemCreator->createItem($delivery, $category);
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $this->taskCreator->createTasks(
            2,
            $itemAttempt,
            'scoring',
            $enrollment,
            Task::STATUS_SCORED,
            null,
            true
        );

        self::assertSame(2, $this->subject->countByUserItemAndBookmarked($user, $item));
    }

    /**
     * @throws ReflectionException
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCountByUserItemAndUnscored(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $category = 'category';

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $category);
        $item = $this->itemCreator->createItem($delivery, $category);
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $this->taskCreator->createTasks(
            2,
            $itemAttempt,
            'scoring',
            $enrollment,
            Task::STATUS_UNSCORED,
            null,
            true
        );

        self::assertSame(2, $this->subject->countByUserItemAndUnscored($user, $item));
    }

    /**
     * @throws ReflectionException
     */
    public function testFindAllToBeSubmittedUserLti(): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, 'category');
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, 'category');

        $this->taskCreator->createTasksOfEachStatus(2, $itemAttempt, $enrollment);

        $taskCollection = $this->subject->findAllToBeSubmittedUserLti($user, 'scoring');

        self::assertCount(2, $taskCollection);
    }

    public function taskStatusesDataProvider(): array
    {
        return [
            [
                ['unscored'],
            ],
            [
                ['scored'],
            ],
            [
                ['submitted'],
            ],
            [
                ['scored', 'scored'],
            ],
            [
                ['unscored', 'submitted'],
            ],
            [
                ['scored', 'submitted'],
            ],
            [
                ['unscored', 'scored', 'submitted'],
            ],
        ];
    }

    /**
     * @dataProvider countByCriteriaDataProvider
     * @throws NoResultException
     * @throws NonUniqueResultException
     * @throws QueryCriteriaException
     * @throws ReflectionException
     */
    public function testItCanCountTasksByCriteria(
        string $userRef,
        int $expectedNumber,
        array $filteringCriteria = []
    ): void {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $this->prepareTasks($scoringProject);

        $user = $this->getUserByReference($userRef);

        $criteria = new TaskListQueryCriteria($this->tenant1);
        $criteria->setTargetUser($user);

        foreach ($filteringCriteria as $name => $value) {
            $criteria->addFilteringParameter($name, $value);
        }

        self::assertSame($expectedNumber, $this->subject->countByCriteria($criteria));
    }

    /**
     * @dataProvider findByCriteriaDataProvider
     * @throws QueryCriteriaException
     * @throws ReflectionException
     */
    public function testItCanFindTasksByCriteria(
        string $userRef,
        array $expectedTaskIds,
        array $filteringCriteria = [],
        array $orderingCriteria = [],
        int $limit = null,
        int $offset = null
    ): void {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $this->prepareTasks($scoringProject);

        $user = $this->getUserByReference($userRef);

        $criteria = new TaskListQueryCriteria($this->tenant1);
        $criteria->setTargetUser($user);

        foreach ($filteringCriteria as $name => $value) {
            $criteria->addFilteringParameter($name, $value);
        }

        foreach ($orderingCriteria as $orderingParameter) {
            $criteria->addOrderingParameter($orderingParameter);
        }

        if ($limit) {
            $criteria->setLimit($limit);
        }

        if ($offset) {
            $criteria->setOffset($offset);
        }

        $tasks = $this->subject->findByCriteria($criteria);
        $this->assertTaskListConsistsOfTasksWithIds($tasks->getValues(), $expectedTaskIds);
    }

    public function countByCriteriaDataProvider(): array
    {
        return [
            [WorkflowUsersFixture::T1_USER_1_REF, 30],
            [WorkflowUsersFixture::T1_USER_1_REF, 15, ['deliveryId' => DeliveriesFixture::T1_DELIVERY_1_REF]],
            [WorkflowUsersFixture::T1_USER_1_REF, 10, ['status' => 'scored']],
            [WorkflowUsersFixture::T1_USER_2_REF, 9, ['deliveryId' => DeliveriesFixture::T1_DELIVERY_1_REF]],
        ];
    }

    public function findByCriteriaDataProvider(): array
    {
        return [
            'no-restrictions' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
            ],
            'order-by-id-desc' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['39', '38', '37', '36', '35', '34', '33', '32', '31', '30'],
                [],
                ['-id'],
            ],
            'limit-3' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['01', '02', '03'],
                [],
                [],
                3,
            ],
            'limit-3-offset-3' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['04', '05', '06'],
                [],
                [],
                3,
                3,
            ],
            'filter-by-delivery-id' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10'],
                ['deliveryId' => DeliveriesFixture::T1_DELIVERY_1_REF],
            ],
            'filter-by-status' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                ['06', '07', '08', '09', '10', '30', '31', '32', '33', '34'],
                ['status' => 'scored'],
            ],
            'filter-by-delivery-id-by-another-user' => [
                WorkflowUsersFixture::T1_USER_2_REF,
                ['16', '17', '18', '19', '20', '21', '22', '23', '24'],
                ['deliveryId' => DeliveriesFixture::T1_DELIVERY_1_REF],
            ],
        ];
    }

    public function iterateByCriteriaDataProvider(): array
    {
        return [
            'no-restrictions' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [
                    1,
                    2,
                    3,
                    4,
                    5,
                    6,
                    7,
                    8,
                    9,
                    10,
                    11,
                    12,
                    13,
                    14,
                    15,
                    25,
                    26,
                    27,
                    28,
                    29,
                    30,
                    31,
                    32,
                    33,
                    34,
                    35,
                    36,
                    37,
                    38,
                    39,
                ],
            ],
            'order-by-id-desc' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [39, 38, 37, 36, 35, 34, 33, 32, 31, 30],
                [],
                ['-id'],
                10,
            ],
            'limit-3' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [1, 2, 3],
                [],
                [],
                3,
            ],
            'limit-3-offset-3' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [4, 5, 6],
                [],
                [],
                3,
                3,
            ],
            'filter-by-delivery-id' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15],
                ['deliveryId' => 1],
            ],
            'filter-by-status' => [
                WorkflowUsersFixture::T1_USER_1_REF,
                [6, 7, 8, 9, 10, 30, 31, 32, 33, 34],
                ['status' => 'scored'],
            ],
            'filter-by-delivery-id-by-another-user' => [
                WorkflowUsersFixture::T1_USER_2_REF,
                [16, 17, 18, 19, 20, 21, 22, 23, 24],
                ['deliveryId' => 1],
            ],
        ];
    }

    public function testFindTaskAssignedToUserThrowsExceptionIfTaskNotFound(): void
    {
        $nonExistingTaskId = new TaskId('99999');
        $this->expectException(TaskNotFoundException::class);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);
        $this->subject->findTaskAssignedToUser($nonExistingTaskId, $user);
    }

    /**
     * @throws ReflectionException
     */
    public function testCountByEnrollment(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, 'criterion', 'scorer');

        $item1 = $this->itemCreator->createItem($delivery1, 'criterion');
        $this->deliveryLinker->linkDelivery($item1->getDelivery(), $scoringProject);

        $itemAttempt1 = $this->itemAttemptCreator->createItemAttempt($item1);
        $this->taskCreator->createScoringTasks(2, $itemAttempt1, $enrollment);

        $item2 = $this->itemCreator->createItem($delivery1, 'criterion');
        $this->deliveryLinker->linkDelivery($item2->getDelivery(), $scoringProject);

        $itemAttempt2 = $this->itemAttemptCreator->createItemAttempt($item2);
        $this->taskCreator->createScoringTasks(2, $itemAttempt2, $enrollment);

        $item3 = $this->itemCreator->createItem($delivery2, 'criterion');
        $this->deliveryLinker->linkDelivery($item1->getDelivery(), $scoringProject);

        $itemAttempt3 = $this->itemAttemptCreator->createItemAttempt($item3);
        $this->taskCreator->createScoringTasks(2, $itemAttempt3, $enrollment);

        $item4 = $this->itemCreator->createItem($delivery2, 'criterion');
        $this->deliveryLinker->linkDelivery($item2->getDelivery(), $scoringProject);

        $itemAttempt4 = $this->itemAttemptCreator->createItemAttempt($item4);
        $this->taskCreator->createScoringTasks(2, $itemAttempt4, $enrollment);

        self::assertSame(
            8,
            $this->subject->countByEnrollment($enrollment)
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testCountTasksInDeliveryByScorerEnrollment(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, 'criterion', 'scorer');

        $item1 = $this->itemCreator->createItem($delivery1, 'criterion');
        $this->deliveryLinker->linkDelivery($item1->getDelivery(), $scoringProject);

        $itemAttempt1 = $this->itemAttemptCreator->createItemAttempt($item1);
        $this->taskCreator->createScoringTasks(2, $itemAttempt1, $enrollment);

        $item2 = $this->itemCreator->createItem($delivery1, 'criterion');
        $this->deliveryLinker->linkDelivery($item2->getDelivery(), $scoringProject);

        $itemAttempt2 = $this->itemAttemptCreator->createItemAttempt($item2);
        $this->taskCreator->createScoringTasks(2, $itemAttempt2, $enrollment);

        $item3 = $this->itemCreator->createItem($delivery2, 'criterion');
        $this->deliveryLinker->linkDelivery($item1->getDelivery(), $scoringProject);

        $itemAttempt3 = $this->itemAttemptCreator->createItemAttempt($item3);
        $this->taskCreator->createScoringTasks(2, $itemAttempt3, $enrollment);

        $item4 = $this->itemCreator->createItem($delivery2, 'criterion');
        $this->deliveryLinker->linkDelivery($item2->getDelivery(), $scoringProject);

        $itemAttempt4 = $this->itemAttemptCreator->createItemAttempt($item4);
        $this->taskCreator->createScoringTasks(2, $itemAttempt4, $enrollment);

        self::assertSame(
            4,
            $this->subject->countTasksInDeliveryByScorerEnrollment($delivery1, $enrollment)
        );
    }

    public function testCountTasksInDeliveryByScorerEnrollmentThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Enrollment with role `reviewer` cannot be used to count tasks in delivery by scorer enrollment.');

        $enrollmentMock = $this->createMock(Enrollment::class);
        $enrollmentMock
            ->expects(self::any())
            ->method('getRole')
            ->willReturn(EnrollmentRole::reviewer());

        $this->subject->countTasksInDeliveryByScorerEnrollment($this->createMock(Delivery::class), $enrollmentMock);
    }

    /**
     * @throws ReflectionException
     */
    public function testCountReviewTasksInDeliveryByScorerEnrollment(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        // Add essential data.
        $scorerEnrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);
        $reviewerEnrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, 'criterion', 'reviewer');

        $item1 = $this->itemCreator->createItem($delivery1, 'criterion');
        $this->deliveryLinker->linkDelivery($delivery1, $scoringProject);

        $itemAttempt1 = $this->itemAttemptCreator->createItemAttempt($item1);
        $this->taskCreator->createTask($itemAttempt1, 'scoring', $scorerEnrollment);

        [$forcedReviewTask,] = $this->taskCreator->createReviewTasks(2, $itemAttempt1, $reviewerEnrollment);

        // Add "noise" data.
        $this->deliveryLinker->linkDelivery($delivery2, $scoringProject);

        $item2 = $this->itemCreator->createItem($delivery2, 'criterion');

        $itemAttempt2 = $this->itemAttemptCreator->createItemAttempt($item2);
        $this->taskCreator->createTask($itemAttempt2, 'scoring', $scorerEnrollment);

        // Asserts.

        self::assertSame(
            2,
            $this->subject->countReviewTasksInDeliveryByScorerEnrollment($delivery1, $scorerEnrollment)
        );

        $forcedReviewTask->setSource(Task::SOURCE_SCORING_VIOLATION);
        $this->entityManager->persist($forcedReviewTask);
        $this->entityManager->flush();

        self::assertSame(
            1,
            $this->subject->countReviewTasksInDeliveryByScorerEnrollment($delivery1, $scorerEnrollment)
        );
    }

    public function testCountReviewTasksInDeliveryByScorerEnrollmentThrowsException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Enrollment with role `reviewer` cannot be used to count review tasks in delivery by scorer enrollment.');

        $enrollmentMock = $this->createMock(Enrollment::class);
        $enrollmentMock
            ->expects(self::any())
            ->method('getRole')
            ->willReturn(EnrollmentRole::reviewer());

        $this->subject->countReviewTasksInDeliveryByScorerEnrollment(
            $this->createMock(Delivery::class),
            $enrollmentMock
        );
    }

    /**
     * @throws ReflectionException
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testGetUserProgressByScoringProject(): void
    {
        $sp = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_3_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $this->deliveryLinker->linkDelivery($delivery, $sp);

        $input = [
            [
                'userRef' => WorkflowUsersFixture::T1_USER_1_REF,
                'workload' => ['unscored' => 2, 'scored' => 3, 'submitted' => 4],
            ],
            [
                'userRef' => WorkflowUsersFixture::T1_USER_2_REF,
                'workload' => ['unscored' => 3, 'scored' => 4, 'submitted' => 5],
            ],
        ];

        foreach ($input as $userCase) {
            $user = $this->getUserByReference($userCase['userRef']);
            $enrollments = [
                'scoring' => $this->enrollmentCreator->enrollUser($user, $sp, 'criterion', 'scorer'),
                'review' => $this->enrollmentCreator->enrollUser($user, $sp, 'criterion', 'reviewer'),
            ];

            $expectedWorkload = $userCase['workload'];
            foreach ($expectedWorkload as $status => $numTasks) {
                for ($i = 0; $i < $numTasks; $i++) {
                    $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery);
                    $type = array_rand($enrollments);
                    $enrollment = $enrollments[$type];
                    $this->taskCreator->createTask($itemAttempt, $type, $enrollment, $status);
                }
            }

            $workProgress = $this->subject->getUserProgressByScoringProject($user, $sp);
            self::assertSame(
                [
                    'numTasksUnscored' => $expectedWorkload['unscored'],
                    'numTasksScored' => $expectedWorkload['scored'],
                    'numTasksSubmitted' => $expectedWorkload['submitted'],
                    'numTasksBookmarked' => 0,
                ],
                $workProgress->toArray()
            );
        }
    }

    /**
     * @throws ReflectionException
     */
    public function testFindFirstUnscoredTaskForEnrollmentsThrowsException(): void
    {
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF)
        );

        $this->expectException(TaskNotFoundException::class);
        $this->expectExceptionMessage(sprintf('Unable to find any unscored task for enrollments `%s`', $enrollment->getId()->asString()));

        $this->subject->findFirstUnscoredTaskForEnrollments(new EnrollmentCollection([$enrollment]));
    }

    /**
     * @throws ReflectionException
     */
    public function testFindFirstUnscoredTaskForEnrollments(): void
    {
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF)
        );

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $this->taskCreator
            ->createTasks(1, $itemAttempt, TaskType::scoring()->asString(), $enrollment, Task::STATUS_SCORED);
        $this->taskCreator
            ->createTasks(1, $itemAttempt, TaskType::scoring()->asString(), $enrollment, Task::STATUS_SUBMITTED);
        $tasks = $this->taskCreator
            ->createTasks(3, $itemAttempt, TaskType::scoring()->asString(), $enrollment);

        self::assertSame(
            $tasks[0],
            $this->subject->findFirstUnscoredTaskForEnrollments(new EnrollmentCollection([$enrollment]))
        );
    }

    /**
     * @throws ReflectionException
     */
    public function testFindFirstUnscoredTaskForEnrollmentsLtiThrowsException(): void
    {
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF)
        );

        $this->expectException(TaskNotFoundException::class);
        $this->expectExceptionMessage(sprintf('Unable to find any unscored task for enrollments `%s`', $enrollment->getId()->asString()));

        $this->subject->findFirstUnscoredTaskForEnrollmentsLti(new EnrollmentCollection([$enrollment]), []);
    }

    /**
     * @throws ReflectionException
     */
    public function testFindFirstUnscoredTaskForEnrollmentsLti(): void
    {
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF)
        );

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $tasks = $this->taskCreator->createTasks(3, $itemAttempt, TaskType::scoring()->asString(), $enrollment);

        self::assertSame(
            $tasks[0],
            $this->subject->findFirstUnscoredTaskForEnrollmentsLti(new EnrollmentCollection([$enrollment]), [])
        );
    }

    /**
     * @throws ReflectionException
     * @throws RandomException
     */
    public function testUnassignAllFromTheUser(): void
    {
        $criterion = 'criterion';
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, $criterion);
        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject, $criterion);
        $this->taskCreator->createRandomNumberOfBookmarkedScoredScoringTasks($itemAttempt, $enrollment);

        self::assertGreaterThan(0, $this->subject->count(['enrollment' => $enrollment]));
        $this->subject->unassignAllFromTheUser($user->getId());
        self::assertEquals(0, $this->subject->count(['enrollment' => $enrollment]));
    }

    private function countTasksHavingOneOfStatuses(array $tasks, array $statuses): int
    {
        return count(
            array_filter(
                $tasks,
                static function (Task $task) use ($statuses) {
                    return in_array($task->getStatus(), $statuses, true);
                }
            )
        );
    }

    /**
     * @throws ReflectionException
     */
    private function prepareTasks(ScoringProject $scoringProject): void
    {
        self::assertEmpty($this->entityManager->getRepository(Task::class)->findAll());

        $user1 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user2 = $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF);

        $itemAttempts = [
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_2_REF),
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I3_ITEM_ATTEMPT_1_REF),
        ];

        $enrollment1 = $this->enrollmentCreator->enrollUser($user1, $scoringProject);
        $enrollment2 = $this->enrollmentCreator->enrollUser($user2, $scoringProject);

        foreach ($itemAttempts as $itemAttempt) {
            $this->taskCreator->createTasks(5, $itemAttempt, 'scoring', $enrollment1, 'unscored');
            $this->taskCreator->createTasks(5, $itemAttempt, 'scoring', $enrollment1, 'scored');
            $this->taskCreator->createTasks(5, $itemAttempt, 'scoring', $enrollment1, 'submitted');
            $this->taskCreator->createTasks(3, $itemAttempt, 'scoring', $enrollment2, 'unscored');
            $this->taskCreator->createTasks(3, $itemAttempt, 'scoring', $enrollment2, 'scored');
            $this->taskCreator->createTasks(3, $itemAttempt, 'scoring', $enrollment2, 'submitted');
        }
    }

    private function assertTaskListConsistsOfTasksWithIds(array $tasks, array $expectedTaskIds): void
    {
        self::assertSame(
            $expectedTaskIds,
            array_map(
                static function (Task $task) {
                    return $task->getId()->asString();
                },
                $tasks
            )
        );
    }
}
