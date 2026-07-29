<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\Test;
use App\Domain\Entity\TestAttempt;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Domain\ValueObject\Id\ItemId;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\Id\TestAttemptId;
use App\Domain\ValueObject\Id\TestId;
use App\Domain\ValueObject\TaskType;
use App\Model\WorkProgressPerTaskType;
use App\Repository\Query\Builder\QueryCriteriaBuilder;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use DateTimeImmutable;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\Repository\TaskRepository
 *
 * @group unit
 */
final class TaskRepositoryTest extends TestCase
{
    private const TASK_ID = 'task_123';
    private const TENANT_ID = 'tenant_123';
    private const USER_ID = 'user_123';

    private Expr&MockObject $expr;
    private AbstractQuery&MockObject $query;
    private QueryBuilder&MockObject $queryBuilder;
    private QueryCriteriaBuilder&MockObject $queryCriteriaBuilder;
    private ManagerRegistry&MockObject $registry;

    protected function setUp(): void
    {
        $this->registry = $this->createMock(ManagerRegistry::class);
        $this->queryCriteriaBuilder = $this->createMock(QueryCriteriaBuilder::class);
        $this->queryBuilder = $this->createMock(QueryBuilder::class);
        $this->query = $this->createMock(AbstractQuery::class);
        $this->expr = $this->createMock(Expr::class);

        $this->setupQueryBuilderChain();
        $this->setupExpressionBuilder();
    }

    public function testBulkInsertFromItemTasksWithEmptyCollectionReturnsEarly(): void
    {
        $this->expectNotToPerformAssertions();

        $tasks = new TaskCollection([]);
        $repository = $this->createRepository();

        $repository->bulkInsertFromItemTasks($tasks);
    }

    public function testBulkInsertFromTestTasksWithEmptyCollectionReturnsEarly(): void
    {
        $this->expectNotToPerformAssertions();

        $tasks = new TaskCollection([]);
        $repository = $this->createRepository();

        $repository->bulkInsertFromTestTasks($tasks);
    }

    public function testBulkUpdateStatusByIdsWithEmptyArrayReturnsZero(): void
    {
        $repository = $this->createRepository();

        $result = $repository->bulkUpdateStatusByIds([], Task::STATUS_SUBMITTED);

        $this->assertSame(0, $result);
    }

    public function testBulkUpdateStatusByIdsWithSubmittedAtSetsParameter(): void
    {
        $submittedAt = new DateTimeImmutable('2026-01-01 12:00:00');

        $this->queryBuilder
            ->expects($this->exactly(2))
            ->method('set')
            ->willReturnSelf();

        $this->query
            ->expects($this->once())
            ->method('execute')
            ->willReturn(1);

        $repository = $this->createRepository();

        $result = $repository->bulkUpdateStatusByIds(['id1'], Task::STATUS_SUBMITTED, $submittedAt);

        $this->assertSame(1, $result);
    }

    public function testBulkUpdateStatusByIdsWithTasksReturnsCount(): void
    {
        $this->query
            ->expects($this->once())
            ->method('execute')
            ->willReturn(3);

        $repository = $this->createRepository();

        $result = $repository->bulkUpdateStatusByIds(['id1', 'id2', 'id3'], Task::STATUS_SUBMITTED);

        $this->assertSame(3, $result);
    }

    public function testFindFirstSessionTokenIdByTaskIdsWithEmptyArrayReturnsNull(): void
    {
        $repository = $this->createRepository();

        $result = $repository->findFirstSessionTokenIdByTaskIds([]);

        $this->assertNull($result);
    }

    public function testFindFirstSessionTokenIdByTaskIdsReturnsSessionTokenIdWhenFound(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn('session_123');

        $repository = $this->createRepository();

        $result = $repository->findFirstSessionTokenIdByTaskIds(['id1', 'id2']);

        $this->assertSame('session_123', $result);
    }

    public function testFindFirstSessionTokenIdByTaskIdsReturnsNullWhenNoResult(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willThrowException(new NoResultException());

        $repository = $this->createRepository();

        $result = $repository->findFirstSessionTokenIdByTaskIds(['id1']);

        $this->assertNull($result);
    }

    public function testCountAllByItemAttemptAndUserIdAndTaskTypeReturnsCount(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $repository = $this->createRepositoryWithCount(5);

        $result = $repository->countAllByItemAttemptAndUserIdAndTaskType($itemAttempt, $sessionToken, $taskType);

        $this->assertSame(5, $result);
    }

    public function testCountAllByItemAttemptAndUserIdAndTaskTypeWithAppealSession(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(true);
        $taskType = TaskType::fromString(TaskType::TYPE_REVIEW);

        $repository = $this->createRepositoryWithCount(2);

        $result = $repository->countAllByItemAttemptAndUserIdAndTaskType($itemAttempt, $sessionToken, $taskType);

        $this->assertSame(2, $result);
    }

    public function testCountAllByItemAttemptsAndUserIdAndTaskTypeReturnsCount(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $itemAttemptId = $this->createMock(ItemAttemptId::class);
        $itemAttempt->method('getId')->willReturn($itemAttemptId);

        $itemAttempts = new ItemAttemptCollection([$itemAttempt]);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(3);

        $repository = $this->createRepository();

        $result = $repository->countAllByItemAttemptsAndUserIdAndTaskType($itemAttempts, self::USER_ID, $taskType);

        $this->assertSame(3, $result);
    }

    public function testCountAllByItemAttemptsAndUserIdAndTaskTypeWithReadOnlyReturnsCount(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $itemAttemptId = $this->createMock(ItemAttemptId::class);
        $itemAttempt->method('getId')->willReturn($itemAttemptId);

        $itemAttempts = new ItemAttemptCollection([$itemAttempt]);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(5);

        $repository = $this->createRepository();

        $result = $repository->countAllByItemAttemptsAndUserIdAndTaskType($itemAttempts, self::USER_ID, $taskType, true);

        $this->assertSame(5, $result);
    }

    public function testCountAllByTestAttemptAndUserIdAndTaskTypeReturnsCount(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $repository = $this->createRepositoryWithCount(3);

        $result = $repository->countAllByTestAttemptAndUserIdAndTaskType($testAttempt, $sessionToken, $taskType);

        $this->assertSame(3, $result);
    }

    public function testCountAllByTestAttemptAndUserIdAndTaskTypeWithAppealSession(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(true);
        $taskType = TaskType::fromString(TaskType::TYPE_REVIEW);

        $repository = $this->createRepositoryWithCount(8);

        $result = $repository->countAllByTestAttemptAndUserIdAndTaskType($testAttempt, $sessionToken, $taskType);

        $this->assertSame(8, $result);
    }

    public function testCountAllByTestAttemptsAndUserIdAndTaskTypeReturnsCount(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $testAttemptId = $this->createMock(TestAttemptId::class);
        $testAttempt->method('getId')->willReturn($testAttemptId);

        $testAttempts = new TestAttemptCollection([$testAttempt]);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(7);

        $repository = $this->createRepository();

        $result = $repository->countAllByTestAttemptsAndUserIdAndTaskType($testAttempts, self::USER_ID, $taskType);

        $this->assertSame(7, $result);
    }

    public function testCountByCriteriaWithItemScopeReturnsCount(): void
    {
        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);

        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(10);

        $repository = $this->createRepository();

        $result = $repository->countByCriteria($criteria);

        $this->assertSame(10, $result);
    }

    public function testCountByCriteriaWithTestScopeReturnsCount(): void
    {
        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(true);

        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(5);

        $repository = $this->createRepository();

        $result = $repository->countByCriteria($criteria);

        $this->assertSame(5, $result);
    }

    public function testCountByUserAndItemReturnsZeroWhenNotFound(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItem($user, $item);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndItemsWithBookmarkedOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItems($user, [$item], [], false, true);

        $this->assertSame(['item_123' => 0], $result);
    }

    public function testCountByUserAndItemsWithCurrentAttemptOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['itemId' => 'item_123', 'cnt' => 2]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItems($user, [$item], [], true);

        $this->assertSame(['item_123' => 2], $result);
    }

    public function testCountByUserAndItemsWithEmptyItemsReturnsEmpty(): void
    {
        $user = new User(self::USER_ID);
        $repository = $this->createRepository();

        $result = $repository->countByUserAndItems($user, []);

        $this->assertSame([], $result);
    }

    public function testCountByUserAndItemsWithStatusesFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['itemId' => 'item_123', 'cnt' => 5]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItems(
            $user,
            [$item],
            [Task::STATUS_SCORED, Task::STATUS_SUBMITTED],
        );

        $this->assertSame(['item_123' => 5], $result);
    }

    public function testCountByUserAndItemWithBookmarkedOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItem($user, $item, [], false, true);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndItemWithCurrentAttemptOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItem($user, $item, [], true);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndItemWithResultReturnsCount(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['itemId' => 'item_123', 'cnt' => 5]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItem($user, $item);

        $this->assertSame(5, $result);
    }

    public function testCountByUserAndItemWithStatusesFilters(): void
    {
        $user = new User(self::USER_ID);
        $item = $this->createMock(Item::class);
        $itemId = $this->createMock(ItemId::class);
        $itemId->method('asString')->willReturn('item_123');
        $item->method('getId')->willReturn($itemId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['itemId' => 'item_123', 'cnt' => 3]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndItem($user, $item, [Task::STATUS_SCORED]);

        $this->assertSame(3, $result);
    }

    public function testCountByUserAndTestReturnsZeroWhenNotFound(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTest($user, $test);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndTestsWithBookmarkedOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTests($user, [$test], [], false, true);

        $this->assertSame(['test_123' => 0], $result);
    }

    public function testCountByUserAndTestsWithCurrentAttemptOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTests($user, [$test], [], true);

        $this->assertSame(['test_123' => 0], $result);
    }

    public function testCountByUserAndTestsWithEmptyTestsReturnsEmpty(): void
    {
        $user = new User(self::USER_ID);
        $repository = $this->createRepository();

        $result = $repository->countByUserAndTests($user, []);

        $this->assertSame([], $result);
    }

    public function testCountByUserAndTestsWithStatusesFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['testId' => 'test_123', 'cnt' => 3]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTests(
            $user,
            [$test],
            [Task::STATUS_SCORED],
        );

        $this->assertSame(['test_123' => 3], $result);
    }

    public function testCountByUserAndTestWithBookmarkedOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTest($user, $test, [], false, true);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndTestWithCurrentAttemptOnlyFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTest($user, $test, [], true);

        $this->assertSame(0, $result);
    }

    public function testCountByUserAndTestWithResultReturnsCount(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['testId' => 'test_123', 'cnt' => 7]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTest($user, $test);

        $this->assertSame(7, $result);
    }

    public function testCountByUserAndTestWithStatusesFilters(): void
    {
        $user = new User(self::USER_ID);
        $test = $this->createMock(Test::class);
        $testId = $this->createMock(TestId::class);
        $testId->method('asString')->willReturn('test_123');
        $test->method('getId')->willReturn($testId);

        $this->query
            ->method('getScalarResult')
            ->willReturn([['testId' => 'test_123', 'cnt' => 2]]);

        $repository = $this->createRepository();

        $result = $repository->countByUserAndTest($user, $test, [Task::STATUS_SUBMITTED]);

        $this->assertSame(2, $result);
    }

    public function testDeliveryProgressByUserBatchWithDataReturnsMapping(): void
    {
        $user = new User(self::USER_ID);

        $this->query
            ->method('getArrayResult')
            ->willReturnOnConsecutiveCalls(
                [['deliveryId' => 'delivery_1', 'type' => TaskType::TYPE_SCORING, 'numTasksUnscored' => 5, 'numTasksScored' => 3, 'numTasksSubmitted' => 2, 'numTasksBookmarked' => 1]],
                [['deliveryId' => 'delivery_2', 'type' => TaskType::TYPE_REVIEW, 'numTasksUnscored' => 1, 'numTasksScored' => 0, 'numTasksSubmitted' => 0, 'numTasksBookmarked' => 0]],
            );

        $repository = $this->createRepository();

        $result = $repository->deliveryProgressByUserBatch($user, ['delivery_1', 'delivery_2']);

        $this->assertCount(2, $result);
        $this->assertArrayHasKey('delivery_1', $result);
        $this->assertArrayHasKey('delivery_2', $result);
        $this->assertInstanceOf(WorkProgressPerTaskType::class, $result['delivery_1']);
    }

    public function testDeliveryProgressByUserBatchWithEmptyIdsReturnsEmpty(): void
    {
        $user = new User(self::USER_ID);
        $repository = $this->createRepository();

        $result = $repository->deliveryProgressByUserBatch($user, []);

        $this->assertSame([], $result);
    }

    public function testDeliveryProgressByUserBatchWithMissingDeliveryIdInResultSkipsRow(): void
    {
        $user = new User(self::USER_ID);

        $this->query
            ->method('getArrayResult')
            ->willReturnOnConsecutiveCalls(
                [['deliveryId' => 'unknown_delivery', 'type' => TaskType::TYPE_SCORING, 'numTasksUnscored' => 5, 'numTasksScored' => 3, 'numTasksSubmitted' => 2, 'numTasksBookmarked' => 1]],
                [],
            );

        $repository = $this->createRepository();

        $result = $repository->deliveryProgressByUserBatch($user, ['delivery_1']);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('delivery_1', $result);
    }

    public function testDeliveryProgressByUserReturnsWorkProgressPerTaskType(): void
    {
        $user = new User(self::USER_ID);

        $this->query
            ->expects($this->exactly(2))
            ->method('getArrayResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->deliveryProgressByUser('delivery_123', $user);

        $this->assertInstanceOf(WorkProgressPerTaskType::class, $result);
    }

    public function testFindAllByDeliveryExecutionIdAndScorerReturnsArray(): void
    {
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([$task]);

        $repository = $this->createRepository();

        $result = $repository->findAllByDeliveryExecutionIdAndScorer(self::USER_ID, 'exec_123');

        $this->assertCount(1, $result);
        $this->assertSame($task, $result[0]);
    }

    public function testFindAllByDeliveryExecutionIdAndScorerReturnsEmptyArray(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByDeliveryExecutionIdAndScorer(self::USER_ID, 'exec_123');

        $this->assertSame([], $result);
    }

    public function testFindAllByItemAttemptAndUserIdAndTaskTypeWithAppealSession(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(true);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $sessionToken,
            $taskType,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllByItemAttemptAndUserIdAndTaskTypeWithoutUnscoredOnlyReturnsCollection(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $sessionToken,
            $taskType,
            false,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllByItemAttemptAndUserIdAndTaskTypeWithUnscoredOnlyFilters(): void
    {
        $itemAttempt = $this->createMock(ItemAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $sessionToken,
            $taskType,
            true,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllByTestAttemptAndUserIdAndTaskTypeWithAppealSession(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(true);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByTestAttemptAndUserIdAndTaskType(
            $testAttempt,
            $sessionToken,
            $taskType,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllByTestAttemptAndUserIdAndTaskTypeWithoutUnscoredOnlyReturnsCollection(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByTestAttemptAndUserIdAndTaskType(
            $testAttempt,
            $sessionToken,
            $taskType,
            false,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllByTestAttemptAndUserIdAndTaskTypeWithUnscoredOnlyFilters(): void
    {
        $testAttempt = $this->createMock(TestAttempt::class);
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn(self::USER_ID);
        $sessionToken->method('isAppeal')->willReturn(false);

        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllByTestAttemptAndUserIdAndTaskType(
            $testAttempt,
            $sessionToken,
            $taskType,
            true,
        );

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllToBeSubmittedByDeliveryExecutionIdWithoutTaskType(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllToBeSubmittedByDeliveryExecutionId('exec_123');

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllToBeSubmittedByDeliveryExecutionIdWithTaskTypeFilters(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findAllToBeSubmittedByDeliveryExecutionId('exec_123', TaskType::TYPE_SCORING);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindAllToBeSubmittedUserLtiReturnsMergedTasks(): void
    {
        $user = new User(self::USER_ID);
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->exactly(2))
            ->method('getResult')
            ->willReturnOnConsecutiveCalls([$task], []);

        $repository = $this->createRepository();

        $result = $repository->findAllToBeSubmittedUserLti($user, TaskType::TYPE_SCORING, self::TENANT_ID);

        $this->assertInstanceOf(TaskCollection::class, $result);
        $this->assertCount(1, $result);
    }

    public function testFindByCriteriaWithAppealFlagTrue(): void
    {
        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);
        $criteria->method('getTask')->willReturn(null);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findByCriteria($criteria, true);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindByCriteriaWithItemScopeReturnsTaskCollection(): void
    {
        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);
        $criteria->method('getTask')->willReturn(null);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findByCriteria($criteria, false);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindByCriteriaWithTestScopeReturnsTaskCollection(): void
    {
        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(true);
        $criteria->method('getTask')->willReturn(null);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findByCriteria($criteria, true);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindByIdReturnsTaskWhenFound(): void
    {
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willReturn($task);

        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);

        $repository = $this->createRepository();

        $result = $repository->findById(new TaskId(self::TASK_ID), $criteria);

        $this->assertSame($task, $result);
    }

    public function testFindByIdWithItemScopeThrowsNotFoundWhenNoResult(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findById(new TaskId(self::TASK_ID), $criteria);
    }

    public function testFindByIdWithNonUniqueResultThrowsNotFound(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NonUniqueResultException());

        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(false);

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findById(new TaskId(self::TASK_ID), $criteria);
    }

    public function testFindByIdWithTestScopeThrowsNotFoundWhenNoResult(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $criteria = $this->createMock(TaskListQueryCriteria::class);
        $criteria->method('getTenantId')->willReturn(self::TENANT_ID);
        $criteria->method('isScopeTest')->willReturn(true);

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findById(new TaskId(self::TASK_ID), $criteria);
    }

    public function testFindCancelledItemTasksByUserAndSessionReturnsArray(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findCancelledItemTasksByUserAndSession(self::USER_ID, 'session_123');

        $this->assertSame([], $result);
    }

    public function testFindCancelledItemTasksByUserAndSessionWithTasksReturnsArray(): void
    {
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([$task]);

        $repository = $this->createRepository();

        $result = $repository->findCancelledItemTasksByUserAndSession(self::USER_ID, 'session_123');

        $this->assertCount(1, $result);
        $this->assertSame($task, $result[0]);
    }

    public function testFindCancelledTestTasksByUserAndSessionReturnsArray(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findCancelledTestTasksByUserAndSession(self::USER_ID, 'session_123');

        $this->assertSame([], $result);
    }

    public function testFindCancelledTestTasksByUserAndSessionWithTasksReturnsArray(): void
    {
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([$task]);

        $repository = $this->createRepository();

        $result = $repository->findCancelledTestTasksByUserAndSession(self::USER_ID, 'session_123');

        $this->assertCount(1, $result);
    }

    public function testFindCurrentTaskByItemAndTypeReturnsTaskWhenFound(): void
    {
        $task = $this->createMock(Task::class);
        $item = $this->createMock(Item::class);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willReturn($task);

        $repository = $this->createRepository();

        $result = $repository->findCurrentTaskByItemAndType($item, $taskType, 'delivery_exec_123');

        $this->assertSame($task, $result);
    }

    public function testFindCurrentTaskByItemAndTypeThrowsNotFoundWhenNoResult(): void
    {
        $item = $this->createMock(Item::class);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findCurrentTaskByItemAndType($item, $taskType, 'delivery_exec_123');
    }

    public function testFindCurrentTaskByItemAndTypeWithNonUniqueResultThrowsNotFound(): void
    {
        $item = $this->createMock(Item::class);
        $taskType = TaskType::fromString(TaskType::TYPE_SCORING);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NonUniqueResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findCurrentTaskByItemAndType($item, $taskType, 'delivery_exec_123');
    }

    public function testFindFirstUnscoredItemTaskForSessionIdReturnsTaskWhenFound(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willReturn($task);

        $repository = $this->createRepository();

        $result = $repository->findFirstUnscoredItemTaskForSessionId($sessionTokenId);

        $this->assertSame($task, $result);
    }

    public function testFindFirstUnscoredItemTaskForSessionIdThrowsNotFoundWhenNoResult(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findFirstUnscoredItemTaskForSessionId($sessionTokenId);
    }

    public function testFindFirstUnscoredItemTaskForSessionIdWithNonUniqueResultThrowsNotFound(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NonUniqueResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findFirstUnscoredItemTaskForSessionId($sessionTokenId);
    }

    public function testFindFirstUnscoredTestTaskForSessionIdReturnsTaskWhenFound(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');
        $task = $this->createMock(Task::class);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willReturn($task);

        $repository = $this->createRepository();

        $result = $repository->findFirstUnscoredTestTaskForSessionId($sessionTokenId);

        $this->assertSame($task, $result);
    }

    public function testFindFirstUnscoredTestTaskForSessionIdThrowsNotFoundWhenNoResult(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findFirstUnscoredTestTaskForSessionId($sessionTokenId);
    }

    public function testFindFirstUnscoredTestTaskForSessionIdWithNonUniqueResultThrowsNotFound(): void
    {
        $sessionTokenId = new SessionTokenId('session_123');

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NonUniqueResultException());

        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findFirstUnscoredTestTaskForSessionId($sessionTokenId);
    }

    public function testFindLinkedTasksSetsMaxResultsWithDefaultLimit(): void
    {
        $task = $this->createMock(Task::class);
        $itemAttempt = $this->createMock(ItemAttempt::class);

        $task->method('getTestAttempt')->willReturn(null);
        $task->method('getItemAttempt')->willReturn($itemAttempt);

        $this->queryBuilder
            ->expects($this->once())
            ->method('setMaxResults')
            ->with(1)
            ->willReturnSelf();

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findLinkedTasks($task);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindLinkedTasksWithBothTestAttemptAndItemAttemptUsesTestAttempt(): void
    {
        $task = $this->createMock(Task::class);
        $testAttempt = $this->createMock(TestAttempt::class);
        $itemAttempt = $this->createMock(ItemAttempt::class);

        $task->method('getTestAttempt')->willReturn($testAttempt);
        $task->method('getItemAttempt')->willReturn($itemAttempt);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findLinkedTasks($task);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindLinkedTasksWithItemAttemptUsesItemAttemptCondition(): void
    {
        $task = $this->createMock(Task::class);
        $itemAttempt = $this->createMock(ItemAttempt::class);

        $task->method('getTestAttempt')->willReturn(null);
        $task->method('getItemAttempt')->willReturn($itemAttempt);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findLinkedTasks($task);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindLinkedTasksWithScorersToReviewSetsLimit(): void
    {
        $task = $this->createMock(Task::class);
        $itemAttempt = $this->createMock(ItemAttempt::class);

        $task->method('getTestAttempt')->willReturn(null);
        $task->method('getItemAttempt')->willReturn($itemAttempt);

        $this->queryBuilder
            ->expects($this->once())
            ->method('setMaxResults')
            ->with(2)
            ->willReturnSelf();

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findLinkedTasks($task, ['scorer1', 'scorer2']);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testFindLinkedTasksWithTestAttemptUsesTestAttemptCondition(): void
    {
        $task = $this->createMock(Task::class);
        $testAttempt = $this->createMock(TestAttempt::class);

        $task->method('getTestAttempt')->willReturn($testAttempt);
        $task->method('getItemAttempt')->willReturn(null);

        $this->query
            ->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->findLinkedTasks($task);

        $this->assertInstanceOf(TaskCollection::class, $result);
        $this->assertTrue($result->isEmpty());
    }

    public function testFindTaskAssignedToUserReturnsTaskWhenFound(): void
    {
        $task = $this->createMock(Task::class);
        $user = new User(self::USER_ID);

        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willReturn($task);

        $repository = $this->createRepository();

        $result = $repository->findTaskAssignedToUser(new TaskId(self::TASK_ID), $user);

        $this->assertSame($task, $result);
    }

    public function testFindTaskAssignedToUserThrowsNotFoundWhenNoResult(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NoResultException());

        $user = new User(self::USER_ID);
        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findTaskAssignedToUser(new TaskId(self::TASK_ID), $user);
    }

    public function testFindTaskAssignedToUserWithNonUniqueResultThrowsNotFound(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleResult')
            ->willThrowException(new NonUniqueResultException());

        $user = new User(self::USER_ID);
        $repository = $this->createRepository();

        $this->expectException(TaskNotFoundException::class);

        $repository->findTaskAssignedToUser(new TaskId(self::TASK_ID), $user);
    }

    public function testGetAssigneeTasksWithUserLtiWithoutReadOnlyFiltersSubmitted(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('getSessionTokenId')->willReturn('session_123');
        $task->method('getType')->willReturn(TaskType::fromString(TaskType::TYPE_SCORING));

        $this->query
            ->expects($this->exactly(2))
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->getAssigneeTasksWithUserLti($task, self::USER_ID, false);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testGetAssigneeTasksWithUserLtiWithReadOnlyDoesNotFilterSubmitted(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('getSessionTokenId')->willReturn('session_123');
        $task->method('getType')->willReturn(TaskType::fromString(TaskType::TYPE_SCORING));

        $this->query
            ->expects($this->exactly(2))
            ->method('getResult')
            ->willReturn([]);

        $repository = $this->createRepository();

        $result = $repository->getAssigneeTasksWithUserLti($task, self::USER_ID, true);

        $this->assertInstanceOf(TaskCollection::class, $result);
    }

    public function testHasTasksForDeliveryExecutionIdsAndScorerReturnsFalseWhenZero(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(0);

        $repository = $this->createRepository();

        $result = $repository->hasTasksForDeliveryExecutionIdsAndScorer(self::USER_ID, ['exec_1']);

        $this->assertFalse($result);
    }

    public function testHasTasksForDeliveryExecutionIdsAndScorerReturnsTrueWhenFound(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(5);

        $repository = $this->createRepository();

        $result = $repository->hasTasksForDeliveryExecutionIdsAndScorer(self::USER_ID, ['exec_1']);

        $this->assertTrue($result);
    }

    public function testHasTasksForDeliveryIdsAndTestTakerIdsAndScorerReturnsFalseWhenZero(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(0);

        $repository = $this->createRepository();

        $result = $repository->hasTasksForDeliveryIdsAndTestTakerIdsAndScorer(
            self::USER_ID,
            ['delivery_1'],
            ['testtaker_1'],
        );

        $this->assertFalse($result);
    }

    public function testHasTasksForDeliveryIdsAndTestTakerIdsAndScorerReturnsTrueWhenFound(): void
    {
        $this->query
            ->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(3);

        $repository = $this->createRepository();

        $result = $repository->hasTasksForDeliveryIdsAndTestTakerIdsAndScorer(
            self::USER_ID,
            ['delivery_1'],
            ['testtaker_1'],
        );

        $this->assertTrue($result);
    }

    public function testUnassignAllFromTheUserExecutesQuery(): void
    {
        $this->query
            ->expects($this->once())
            ->method('execute');

        $repository = $this->createRepository();

        $repository->unassignAllFromTheUser(self::USER_ID);
    }

    private function createRepository(): TaskRepository
    {
        return new class($this->registry, $this->queryCriteriaBuilder, $this->queryBuilder) extends TaskRepository {
            public function __construct(
                ManagerRegistry $registry,
                QueryCriteriaBuilder $queryCriteriaBuilder,
                private QueryBuilder $queryBuilderMock,
            ) {
                parent::__construct($registry, $queryCriteriaBuilder);
            }

            public function createQueryBuilder($alias, $indexBy = null): QueryBuilder
            {
                return $this->queryBuilderMock;
            }
        };
    }

    private function createRepositoryWithCount(int $countResult): TaskRepository
    {
        return new class($this->registry, $this->queryCriteriaBuilder, $this->queryBuilder, $countResult) extends TaskRepository {
            public function __construct(
                ManagerRegistry $registry,
                QueryCriteriaBuilder $queryCriteriaBuilder,
                private QueryBuilder $queryBuilderMock,
                private int $countResult,
            ) {
                parent::__construct($registry, $queryCriteriaBuilder);
            }

            public function createQueryBuilder($alias, $indexBy = null): QueryBuilder
            {
                return $this->queryBuilderMock;
            }

            public function count(array $criteria = []): int
            {
                return $this->countResult;
            }
        };
    }

    private function setupExpressionBuilder(): void
    {
        $andX = $this->createMock(Expr\Andx::class);
        $orX = $this->createMock(Expr\Orx::class);
        $in = $this->createMock(Expr\Func::class);

        $this->expr->method('andX')->willReturn($andX);
        $this->expr->method('orX')->willReturn($orX);
        $this->expr->method('in')->willReturn($in);
    }

    private function setupQueryBuilderChain(): void
    {
        $this->queryBuilder->method('select')->willReturnSelf();
        $this->queryBuilder->method('where')->willReturnSelf();
        $this->queryBuilder->method('andWhere')->willReturnSelf();
        $this->queryBuilder->method('orWhere')->willReturnSelf();
        $this->queryBuilder->method('join')->willReturnSelf();
        $this->queryBuilder->method('innerJoin')->willReturnSelf();
        $this->queryBuilder->method('leftJoin')->willReturnSelf();
        $this->queryBuilder->method('setParameter')->willReturnSelf();
        $this->queryBuilder->method('setParameters')->willReturnSelf();
        $this->queryBuilder->method('groupBy')->willReturnSelf();
        $this->queryBuilder->method('addGroupBy')->willReturnSelf();
        $this->queryBuilder->method('orderBy')->willReturnSelf();
        $this->queryBuilder->method('addOrderBy')->willReturnSelf();
        $this->queryBuilder->method('setMaxResults')->willReturnSelf();
        $this->queryBuilder->method('setFirstResult')->willReturnSelf();
        $this->queryBuilder->method('update')->willReturnSelf();
        $this->queryBuilder->method('set')->willReturnSelf();
        $this->queryBuilder->method('addSelect')->willReturnSelf();
        $this->queryBuilder->method('getQuery')->willReturn($this->query);
        $this->queryBuilder->method('expr')->willReturn($this->expr);
    }
}
