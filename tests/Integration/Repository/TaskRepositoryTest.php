<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Random\RandomException;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Tests\Traits\SqlCountingTrait;

final class TaskRepositoryTest extends KernelTestCase
{
    use SqlCountingTrait;
    use DatabaseTestingTrait;

    private TaskCreator $taskCreator;
    private string $tenant1;
    private string $tenant2;
    private TaskRepository $subject;
    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->itemCreator = static::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->tenant1 = 'tenant-1';
        $this->tenant2 = 'tenant-2';

        $this->subject = static::getContainer()->get(TaskRepository::class);
    }

    protected function tearDown(): void
    {
        $this->taskCreator->setTargetUser(null);
        $this->taskCreator->setSessionTokenId(null);
        parent::tearDown();
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindTaskById(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $criteria = new TaskListQueryCriteria($itemAttempt->getItem()->getTenantId());
        $foundTask = $this->subject->findById($task->getId(), $criteria);
        self::assertSame($task->getId(), $foundTask->getId());
    }

    public function testItThrowsExceptionIfTaskCannotBeFoundById(): void
    {
        $this->expectException(TaskNotFoundException::class);
        $criteria = new TaskListQueryCriteria($this->tenant1);
        $this->subject->findById(new TaskId('999'), $criteria);
    }

    /**
     * @throws ReflectionException
     */
    public function testItThrowsExceptionIfTaskCannotBeFoundByIdWithWrongTenant(): void
    {
        $this->expectException(TaskNotFoundException::class);

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

        $criteria = new TaskListQueryCriteria($this->tenant2);
        $this->subject->findById($task->getId(), $criteria);
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindReviewTaskForItemAttempt(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $task = $this->taskCreator->createTask($itemAttempt, 'review');

        $foundTasks = $this->subject->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $sessionToken,
            TaskType::fromString(TaskType::TYPE_REVIEW)
        );
        self::assertSame($task->getId(), $foundTasks[0]->getId());
    }

    public function testItThrowsExceptionIfReviewTaskCannotBeFoundForItemAttempt(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->createSessionToken($user);

        $foundTasks = $this->subject->findAllByItemAttemptAndUserIdAndTaskType(
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
            $sessionToken,
            TaskType::fromString(TaskType::TYPE_REVIEW)
        );
        self::assertCount(0, $foundTasks);
    }

    /**
     * @throws ReflectionException
     */
    public function testItCanFindTaskAssignedToUser(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $task = $this->taskCreator->createTask($itemAttempt, 'scoring');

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
    public function testItReturnsAssigneeTasksWithUserLti(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, 'criterion');

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $expectedTasks = array_merge(
            $this->taskCreator->createScoringTasks(2, $itemAttempt, Task::STATUS_UNSCORED),
            $this->taskCreator->createScoringTasks(2, $itemAttempt, Task::STATUS_SCORED)
        );

        $this->taskCreator->createScoringTasks(1, $itemAttempt, Task::STATUS_SUBMITTED);
        $this->taskCreator->createReviewTasks(1, $itemAttempt, Task::STATUS_UNSCORED);

        $expectedResult = [];
        foreach ($expectedTasks as $task) {
            $expectedResult[$task->getId()->asString()] = $task->getStatus();
        }

        $queriedTasks = $this->subject->getAssigneeTasksWithUserLti($expectedTasks[key($expectedTasks)], $user->getUsername());

        self::assertCount(count($expectedTasks), $queriedTasks);
    }

    /**
     * @throws ReflectionException
     */
    public function testFindLinkedTasks(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, 'criterion');

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $scoringTasks = $this->taskCreator->createTasks(1, $itemAttempt, 'scoring', Task::STATUS_SCORED);
        $reviewTasks = $this->taskCreator->createTasks(1, $itemAttempt, 'review', Task::STATUS_SUBMITTED);
        $linkedTasks = $this->subject->findLinkedTasks($scoringTasks[0]);

        self::assertCount(1, $linkedTasks);
        self::assertSame($reviewTasks[0]->getId(), $linkedTasks[0]->getId());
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
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery, 'category');
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $tasks = $this->taskCreator->createTasksOfEachStatus(random_int(1, 5), $itemAttempt);

        $expectedNumTasks = $this->countTasksHavingOneOfStatuses($tasks, $statuses);
        $actualNumTasks = $this->subject->countByUserAndItem($user, $item, $statuses);
        self::assertSame($expectedNumTasks, $actualNumTasks);
    }

    /**
     * @throws ReflectionException
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCountByUserAndItemWithBookmarkedOnly(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery, 'category');
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $this->taskCreator->createTasks(
            2,
            $itemAttempt,
            'scoring',
            Task::STATUS_SCORED,
            null,
            true
        );

        self::assertSame(2, $this->subject->countByUserAndItem($user, $item, [], true, true));
    }

    /**
     * @throws ReflectionException
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCountByUserAndItemCanFilterByStatusAndCurrentItemAttempt(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $item = $this->itemCreator->createItem($delivery, 'category');
        $itemAttempt = $this->itemAttemptCreator->createItemAttempt($item);

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $this->taskCreator->createTasks(
            2,
            $itemAttempt,
            'scoring',
            Task::STATUS_UNSCORED,
            null,
            true
        );

        self::assertSame(2, $this->subject->countByUserAndItem($user, $item, [Task::STATUS_UNSCORED], true));
    }

    /**
     * @throws ReflectionException
     */
    public function testFindAllToBeSubmittedUserLti(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, 'category');

        $sessionToken = $this->createSessionToken($user);
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());

        $this->taskCreator->createTasksOfEachStatus(2, $itemAttempt);

        $taskCollection = $this->subject->findAllToBeSubmittedUserLti($user, 'scoring', $this->tenant1);

        self::assertCount(2, $taskCollection);
    }

    public function taskStatusesDataProvider(): array
    {
        return [
            [['unscored']],
            [['scored']],
            [['submitted']],
            [['scored', 'scored']],
            [['unscored', 'submitted']],
            [['scored', 'submitted']],
            [['unscored', 'scored', 'submitted']],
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
    public function testUnassignAllFromTheUser(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->itemAttemptCreator->createItemAttemptWithItemCategory($delivery, 'criterion');

        $sessionToken = $this->createSessionToken($user);
        $sessionTokenId = $sessionToken->getId()->asString();
        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionTokenId);

        $this->taskCreator->createScoringTasks(3, $itemAttempt, Task::STATUS_SCORED, null, true);

        $initialCount = $this->subject->count(['sessionTokenId' => $sessionTokenId]);
        self::assertGreaterThan(0, $initialCount);

        $this->subject->unassignAllFromTheUser($user->getUsername());

        $this->entityManager->clear();

        self::assertEquals(0, $this->subject->count(['sessionTokenId' => $sessionTokenId]));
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

    private function createSessionToken(User $user): SessionToken
    {
        $sessionToken = $this->sessionTokenCreator->create($user, null);
        $this->entityManager->flush();
        return $sessionToken;
    }
}
