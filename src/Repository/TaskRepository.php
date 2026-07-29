<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Doctrine\SelectedTaskOutputWalker;
use App\Doctrine\SelectedTaskTreeWalker;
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
use App\Domain\Exception\EntityIdIsNotSetException;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Factory\WorkProgressFactory;
use App\Factory\WorkProgressPerTaskTypeFactory;
use App\Model\WorkProgressPerTaskType;
use App\Repository\Query\Builder\QueryCriteriaBuilder;
use App\Repository\Query\TaskListQueryCriteria;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Ulid\Ulid;

/**
 * @method Task|null find($id, $lockMode = null, $lockVersion = null)
 * @method Task[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 * @method Task|null findOneBy(array $criteria, array $orderBy = null)
 */
class TaskRepository extends AbstractRepository
{
    use TaskStatusCountersTrait;

    public const DQL_ALIAS_TASK = 't';
    public const DQL_ALIAS_ITEM = 'i';
    public const DQL_ALIAS_ITEM_ATTEMPT = 'ia';
    public const DQL_ALIAS_TEST = 'tst';
    public const DQL_ALIAS_TEST_ATTEMPT = 'ta';

    public function __construct(
        ManagerRegistry $registry,
        private readonly QueryCriteriaBuilder $queryCriteriaBuilder
    ) {
        parent::__construct($registry, Task::class);
    }

    public function findById(TaskId $taskId, TaskListQueryCriteria $queryCriteria): Task
    {
        try {
            $queryBuilder =  $this->createQueryBuilder('t')
                ->where('t.id = :taskId')
                ->setParameter('taskId', $taskId->asString())
                ->setParameter('tenantId', $queryCriteria->getTenantId());

            if ($queryCriteria->isScopeTest()) {
                $queryBuilder
                    ->join('t.testAttempt', 'ta')
                    ->join('ta.test', 'tst')
                    ->andWhere('tst.tenantId = :tenantId');
            } else {
                $queryBuilder
                    ->join('t.itemAttempt', 'ia')
                    ->join('ia.item', 'i')
                    ->andWhere('i.tenantId = :tenantId');
            }

            return $queryBuilder
                ->getQuery()
                ->getSingleResult();


        } catch (NoResultException|NonUniqueResultException $exception) {
            throw TaskNotFoundException::fromFindById($taskId, $queryCriteria->getTenantId());
        }
    }

    /**
     * @throws TaskNotFoundException
     */
    public function findTaskAssignedToUser(TaskId $taskId, User $user): Task
    {
        try {
            return $this->createQueryBuilder('t')
                ->where('t.id = :taskId')
                ->andWhere('t.userId = :userId')
                ->setParameter('taskId', $taskId->asString())
                ->setParameter('userId', $user->getUsername())
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $exception) {
            throw TaskNotFoundException::fromFindTaskAssignedToUser($taskId, $user);
        }
    }

    public function bulkUpdateStatusByIds(array $taskIds, string $status, ?\DateTimeInterface $submittedAt = null): int
    {
        if (empty($taskIds)) {
            return 0;
        }

        $queryBuilder = $this->createQueryBuilder('t')
            ->update()
            ->set('t.status', ':status')
            ->where('t.id IN (:ids)')
            ->setParameter('status', $status)
            ->setParameter('ids', array_values($taskIds));

        if ($submittedAt !== null) {
            $queryBuilder
                ->set('t.submittedAt', ':submittedAt')
                ->setParameter('submittedAt', $submittedAt);
        }

        return $queryBuilder->getQuery()->execute();
    }

    public function findFirstSessionTokenIdByTaskIds(array $taskIds): ?string
    {
        if ($taskIds === []) {
            return null;
        }

        try {
            return $this->createQueryBuilder('t')
                ->select('t.sessionTokenId')
                ->where('t.id IN (:taskIds)')
                ->andWhere('t.sessionTokenId IS NOT NULL')
                ->setParameter('taskIds', array_values($taskIds))
                ->setMaxResults(1)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (NoResultException) {
            return null;
        }
    }

    public function deliveryProgressByUser(string $taoDeliveryId, User $user): WorkProgressPerTaskType
    {
        $queryBuilderItems = $this->createQueryBuilder('t')
            ->select('t.type')
            ->join('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->where('t.status != :statusCancelled')
            ->andWhere('ia.current = :itemAttemptCurrent')
            ->andWhere('t.userId = :userId')
            ->andWhere('i.taoDeliveryId = :taoDeliveryId')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryId', $taoDeliveryId)
            ->groupBy('t.type');

        $queryBuilderTests = $this->createQueryBuilder('t')
            ->select('t.type')
            ->join('t.testAttempt', 'ta')
            ->join('ta.test', 'tst')
            ->where('t.status != :statusCancelled')
            ->andWhere('ta.current = :testAttemptCurrent')
            ->andWhere('t.userId = :userId')
            ->andWhere('tst.taoDeliveryId = :taoDeliveryId')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryId', $taoDeliveryId)
            ->groupBy('t.type');

        $this->selectStatusCounters($queryBuilderItems);
        $this->selectStatusCounters($queryBuilderTests);

        return WorkProgressPerTaskTypeFactory::create(
            array_merge(
                $queryBuilderItems->getQuery()->getArrayResult(),
                $queryBuilderTests->getQuery()->getArrayResult()
            )
        );
    }

    /**
     * @param string[] $taoDeliveryIds
     * @return array<string, WorkProgressPerTaskType> Map of taoDeliveryId => WorkProgressPerTaskType
     */
    public function deliveryProgressByUserBatch(User $user, array $taoDeliveryIds): array
    {
        if (empty($taoDeliveryIds)) {
            return [];
        }

        $queryBuilderItems = $this->createQueryBuilder('t')
            ->select('i.taoDeliveryId AS deliveryId', 't.type')
            ->join('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->where('t.status != :statusCancelled')
            ->andWhere('ia.current = :itemAttemptCurrent')
            ->andWhere('t.userId = :userId')
            ->andWhere('i.taoDeliveryId IN (:taoDeliveryIds)')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryIds', $taoDeliveryIds)
            ->groupBy('i.taoDeliveryId', 't.type');

        $queryBuilderTests = $this->createQueryBuilder('t')
            ->select('tst.taoDeliveryId AS deliveryId', 't.type')
            ->join('t.testAttempt', 'ta')
            ->join('ta.test', 'tst')
            ->where('t.status != :statusCancelled')
            ->andWhere('ta.current = :testAttemptCurrent')
            ->andWhere('t.userId = :userId')
            ->andWhere('tst.taoDeliveryId IN (:taoDeliveryIds)')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryIds', $taoDeliveryIds)
            ->groupBy('tst.taoDeliveryId', 't.type');

        $this->selectStatusCounters($queryBuilderItems);
        $this->selectStatusCounters($queryBuilderTests);

        $itemsResult = $queryBuilderItems->getQuery()->getArrayResult();
        $testsResult = $queryBuilderTests->getQuery()->getArrayResult();

        $result = [];
        foreach ($taoDeliveryIds as $id) {
            $result[$id] = WorkProgressPerTaskTypeFactory::create([]);
        }
        foreach (array_merge($itemsResult, $testsResult) as $row) {
            $deliveryId = $row['deliveryId'];
            if (isset($result[$deliveryId])) {
                $result[$deliveryId]->add(
                    $row['type'],
                    WorkProgressFactory::createFromNumberArray($row)
                );
            }
        }

        return $result;
    }

    public function countByUserAndItem(User $user, Item $item, array $statuses = [], bool $onlyCurrentItemAttempt = false, bool $bookmarkedOnly = false): int
    {
        $result = $this->countByUserAndItems($user, [$item], $statuses, $onlyCurrentItemAttempt, $bookmarkedOnly);

        return $result[$item->getId()->asString()] ?? 0;
    }

    public function countByUserAndTest(User $user, Test $test, array $statuses = [], bool $onlyCurrentTestAttempt = false, bool $bookmarkedOnly = false): int
    {
        $result = $this->countByUserAndTests($user, [$test], $statuses, $onlyCurrentTestAttempt, $bookmarkedOnly);

        return $result[$test->getId()->asString()] ?? 0;
    }

    /**
     * @param Test[] $tests
     * @return array<string, int> Map of testId => count
     */
    public function countByUserAndTests(User $user, array $tests, array $statuses = [], bool $onlyCurrentTestAttempt = false, bool $bookmarkedOnly = false): array
    {
        if (empty($tests)) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('t');
        $queryBuilder
            ->select('tst.id AS testId', 'COUNT(t) AS cnt')
            ->join(
                't.testAttempt',
                'ta',
                $onlyCurrentTestAttempt ? Join::WITH : null,
                $onlyCurrentTestAttempt ? 'ta.current = :testAttemptCurrent' : null
            )
            ->join('ta.test', 'tst')
            ->where('t.userId = :userId')
            ->andWhere('ta.test IN (:tests)')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('tests', $tests);

        if ($onlyCurrentTestAttempt) {
            $queryBuilder->setParameter('testAttemptCurrent', true);
        }

        if ($bookmarkedOnly) {
            $queryBuilder
                ->andWhere('t.status != :statusCancelled')
                ->andWhere('t.bookmarked = :bookmarked')
                ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
                ->setParameter('bookmarked', true);
        }

        if (!empty($statuses)) {
            $queryBuilder
                ->andWhere('t.status IN (:statuses)')
                ->setParameter('statuses', $statuses);
        }

        $queryBuilder->groupBy('tst.id');
        $rows = $queryBuilder->getQuery()->getScalarResult();

        $result = [];
        foreach ($tests as $test) {
            $result[$test->getId()->asString()] = 0;
        }
        foreach ($rows as $row) {
            $result[(string) $row['testId']] = (int) $row['cnt'];
        }

        return $result;
    }

    /**
     * @param Item[] $items
     * @return array<string, int> Map of itemId => count
     */
    public function countByUserAndItems(User $user, array $items, array $statuses = [], bool $onlyCurrentItemAttempt = false, bool $bookmarkedOnly = false): array
    {
        if (empty($items)) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('t');
        $queryBuilder
            ->select('i.id AS itemId', 'COUNT(t) AS cnt')
            ->join(
                't.itemAttempt',
                'ia',
                $onlyCurrentItemAttempt ? Join::WITH : null,
                $onlyCurrentItemAttempt ? 'ia.current = :itemAttemptCurrent' : null
            )
            ->join('ia.item', 'i')
            ->where('t.userId = :userId')
            ->andWhere('ia.item IN (:items)')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('items', $items);

        if ($onlyCurrentItemAttempt) {
            $queryBuilder->setParameter('itemAttemptCurrent', true);
        }

        if ($bookmarkedOnly) {
            $queryBuilder
                ->andWhere('t.status != :statusCancelled')
                ->andWhere('t.bookmarked = :bookmarked')
                ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
                ->setParameter('bookmarked', true);
        }

        if (!empty($statuses)) {
            $queryBuilder
                ->andWhere('t.status IN (:statuses)')
                ->setParameter('statuses', $statuses);
        }

        $queryBuilder->groupBy('i.id');
        $rows = $queryBuilder->getQuery()->getScalarResult();

        $result = [];
        foreach ($items as $item) {
            $result[$item->getId()->asString()] = 0;
        }
        foreach ($rows as $row) {
            $result[(string) $row['itemId']] = (int) $row['cnt'];
        }

        return $result;
    }

    public function findAllToBeSubmittedUserLti(User $user, string $taskType, string $tenantId): TaskCollection
    {
        $itemTasks = $this
            ->createQueryBuilder('t')
            ->join('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->where('t.userId = :userId')
            ->andWhere('t.status = :statusScored')
            ->andWhere('t.type = :taskType')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->andWhere('i.tenantId = :tenantId')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('statusScored', Task::STATUS_SCORED)
            ->setParameter('taskType', $taskType)
            ->setParameter('tenantId', $tenantId)
            ->getQuery()
            ->getResult();

        $testTasks = $this
            ->createQueryBuilder('t')
            ->join('t.testAttempt', 'ta')
            ->join('ta.test', 'tst')
            ->where('t.userId = :userId')
            ->andWhere('t.status = :statusScored')
            ->andWhere('t.type = :taskType')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->andWhere('tst.tenantId = :tenantId')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('statusScored', Task::STATUS_SCORED)
            ->setParameter('taskType', $taskType)
            ->setParameter('tenantId', $tenantId)
            ->getQuery()
            ->getResult();

        return new TaskCollection(array_merge($itemTasks, $testTasks));

    }

    public function findAllToBeSubmittedByDeliveryExecutionId(string $taoDeliveryExecutionId, ?string $taskType = null): TaskCollection
    {
        $queryBuilder = $this
        ->createQueryBuilder('t')
        ->join('t.itemAttempt', 'ia')
        ->where('t.status = :statusSubmitted')
        ->andWhere('ia.current = :isCurrent')
        ->andWhere('ia.taoDeliveryExecutionId = :taoDeliveryExecutionId')
        ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
        ->setParameter('isCurrent', true)
        ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
    ;

        if($taskType) {
            $queryBuilder
                ->andWhere('t.type = :taskType')
                ->setParameter('taskType', $taskType);
        }

        return new TaskCollection(
            $queryBuilder
                ->getQuery()
                ->getResult()
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByCriteria(TaskListQueryCriteria $criteria): int
    {
        $queryBuilder = $criteria->isScopeTest() ?
            $this->createTestTaskQueryBuilder($criteria->getTenantId()) :
            $this->createItemTaskQueryBuilder($criteria->getTenantId());

        $queryBuilder->select(sprintf('COUNT(%s)', self::DQL_ALIAS_TASK));

        $this->applyCriteria($criteria, $queryBuilder, true);

        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function findByCriteria(TaskListQueryCriteria $criteria, bool $isAppeal): TaskCollection
    {
        $queryBuilder = $criteria->isScopeTest() ?
            $this->createTestTaskQueryBuilder($criteria->getTenantId()) :
            $this->createItemTaskQueryBuilder($criteria->getTenantId());

        $this->applyCriteria($criteria, $queryBuilder);

        $task = $criteria->getTask();
        if (null !== $task) {
            $offset = $this->evaluateOffset($task, $queryBuilder);
            if (null !== $offset) {
                $queryBuilder->setFirstResult($offset);
                $criteria->setOffset($offset); // @todo SOLID violated.
            }
        }

        $queryBuilder
            ->andWhere('t.appeal = :appeal')
            ->setParameter('appeal', $isAppeal);

        return new TaskCollection($queryBuilder->getQuery()->getResult());
    }

    private function evaluateOffset(Task $task, QueryBuilder $queryBuilder): ?int
    {
        $taskRowNumber = $this->findTaskRowNumber($task, $queryBuilder);
        if (null === $taskRowNumber) {
            return null;
        }

        $maxResults = $queryBuilder->getMaxResults();
        if (null === $maxResults || 0 >= $maxResults) {
            return null;
        }

        return (int)floor((($taskRowNumber - 1) / $maxResults)) * $maxResults;
    }

    private function findTaskRowNumber(Task $task, QueryBuilder $queryBuilder): ?int
    {
        $selectedTaskIndexQuery = clone $queryBuilder->getQuery();
        $selectedTaskIndexQuery
            ->setMaxResults(null)
            ->setFirstResult(null)
            ->setParameters(clone $queryBuilder->getParameters())
            ->useQueryCache(false)
            ->setHint(Query::HINT_CUSTOM_TREE_WALKERS, [SelectedTaskTreeWalker::class])
            ->setHint(Query::HINT_CUSTOM_OUTPUT_WALKER, SelectedTaskOutputWalker::class)
            ->setHint(SelectedTaskOutputWalker::SELECTED_TASK_HINT, $task);

        try {
            return (int)$selectedTaskIndexQuery->getSingleScalarResult();
        } catch (NoResultException|NonUniqueResultException $exception) {
            return null;
        }
    }

    /**
     * @return Task[]
     */
    public function findCancelledItemTasksByUserAndSession(string $userId, string $sessionTokenId): array
    {
        return $this->createQueryBuilder('t')
            ->select('t')
            ->join('t.itemAttempt', 'ia')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId = :sessionTokenId')
            ->andWhere('t.status = :statusCancelled')
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $userId)
            ->setParameter('sessionTokenId', $sessionTokenId)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Task[]
     */
    public function findCancelledTestTasksByUserAndSession(string $userId, string $sessionTokenId): array
    {
        return $this->createQueryBuilder('t')
            ->select('t')
            ->join('t.testAttempt', 'ta')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId = :sessionTokenId')
            ->andWhere('t.status = :statusCancelled')
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $userId)
            ->setParameter('sessionTokenId', $sessionTokenId)
            ->getQuery()
            ->getResult();
    }

    public function findCurrentTaskByItemAndType(Item $item, TaskType $taskType, string $taoDeliveryExecutionId): Task
    {
        try {
            return $this->createQueryBuilder('t')
                ->join('t.itemAttempt', 'ia')
                ->where('t.type  = :taskType')
                ->andWhere('ia.taoDeliveryExecutionId = :taoDeliveryExecutionId')
                ->andWhere('ia.current = :itemAttemptCurrent')
                ->andWhere('ia.item = :item')
                ->setParameter('taskType', $taskType->asString())
                ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
                ->setParameter('itemAttemptCurrent', true)
                ->setParameter('item', $item)
                ->getQuery()
                ->getSingleResult();

        } catch (NonUniqueResultException|NoResultException $exception) {
            throw TaskNotFoundException::fromFindCurrentByItemAndTaskType($item,$taskType, $taoDeliveryExecutionId);
        }
    }
    public function getAssigneeTasksWithUserLti(Task $task, string $userId, bool $isReadOnly = false): TaskCollection
    {
         $itemTasksQueryBuilder = $this->createQueryBuilder('t', 't.id')
            ->select('partial t.{id,status, submittedAt}')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId = :sessionTokenId')
            ->andWhere('t.type = :taskType')
            ->setParameter('userId', $userId)
            ->setParameter('sessionTokenId', $task->getSessionTokenId())
            ->setParameter('taskType', $task->getType()->asString())
            ->leftJoin('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->addSelect('ia')
            ->addSelect('i')
            ->addOrderBy('t.orderNumber', 'ASC');


        if (!$isReadOnly) {
            $itemTasksQueryBuilder
                ->andWhere('t.status != :submittedStatus')
                ->setParameter('submittedStatus', Task::STATUS_SUBMITTED);
        }

        $itemTasks = $itemTasksQueryBuilder
            ->getQuery()
            ->getResult();

        $testTasksQueryBuilder = $this->createQueryBuilder('t', 't.id')
            ->select('partial t.{id,status}')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId = :sessionTokenId')
            ->andWhere('t.type = :taskType')
            ->setParameter('userId', $userId)
            ->setParameter('sessionTokenId', $task->getSessionTokenId())
            ->setParameter('taskType', $task->getType()->asString())
            ->leftJoin('t.testAttempt', 'ta')
            ->join('ta.test', 'tst')
            ->addSelect('ta')
            ->addSelect('tst');

        if (!$isReadOnly) {
            $testTasksQueryBuilder
                ->andWhere('t.status != :submittedStatus')
                ->setParameter('submittedStatus', Task::STATUS_SUBMITTED);
        }

        $testTasks = $testTasksQueryBuilder
            ->getQuery()
            ->getResult();

        return new TaskCollection(array_merge($itemTasks, $testTasks));
    }

    public function findLinkedTasks(
        Task $task,
        ?array $scorersToReview = null
    ): TaskCollection
    {
        $limit = 1;
        $result = $this
            ->createQueryBuilder('t')
            ->where('t != :task')
            ->andWhere('t.status = :statusSubmitted');

        if ($task->getTestAttempt()) {
            $result = $result
                ->andWhere('t.testAttempt = :testAttempt')
                ->setParameter('testAttempt', $task->getTestAttempt()
            );
        } else {
            $result = $result
                ->andWhere('t.itemAttempt = :itemAttempt')
                ->setParameter('itemAttempt', $task->getItemAttempt()
            );
        }

        if (is_array($scorersToReview)) {
            $result = $result
                ->andWhere('t.userId IN (:scorersToReview)')
                ->setParameter('scorersToReview', $scorersToReview);

            $limit = count($scorersToReview);
        }

        $result = $result
            ->setParameter('task', $task)
            ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
            ->setMaxResults($limit)
            ->orderBy('t.submittedAt', 'DESC')
            ->getQuery()
            ->getResult();

        return new TaskCollection($result);
    }

    public function countAllByItemAttemptAndUserIdAndTaskType(ItemAttempt $itemAttempt, SessionToken $sessionToken, TaskType $taskType): int
    {
        return $this->count([
            'itemAttempt' => $itemAttempt,
            'userId'    => $sessionToken->getUserId(),
            'appeal'    => $sessionToken->isAppeal(),
            'type' => $taskType->asString()
        ]);
    }

    public function countAllByTestAttemptAndUserIdAndTaskType(TestAttempt $testAttempt, SessionToken $sessionToken, TaskType $taskType): int
    {
        return $this->count([
            'testAttempt' => $testAttempt,
            'userId'    => $sessionToken->getUserId(),
            'appeal'    => $sessionToken->isAppeal(),
            'type' => $taskType->asString()
        ]);
    }

    public function findAllByItemAttemptAndUserIdAndTaskType(
        ItemAttempt $itemAttempt,
        SessionToken $sessionToken,
        TaskType $taskType,
        ?bool $unscoredOnly = false
    ): TaskCollection
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->where('t.userId = :userId')
            ->andWhere('t.type = :taskType')
            ->andWhere('t.itemAttempt = :itemAttempt')
            ->andWhere('t.appeal = :appeal')
            ->setParameter('userId', $sessionToken->getUserId())
            ->setParameter('taskType', $taskType->asString())
            ->setParameter('appeal', $sessionToken->isAppeal())
            ->setParameter('itemAttempt', $itemAttempt);

        if ($unscoredOnly) {
            $queryBuilder
                ->andWhere('t.status != :statusSubmitted')
                ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED);
        }

        return new TaskCollection(
            $queryBuilder->getQuery()->getResult()
        );
    }

    public function findAllByTestAttemptAndUserIdAndTaskType(
        TestAttempt $testAttempt,
        SessionToken $sessionToken,
        TaskType $taskType,
        ?bool $unscoredOnly = false
    ): TaskCollection
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->where('t.userId = :userId')
            ->andWhere('t.type = :taskType')
            ->andWhere('t.testAttempt = :testAttempt')
            ->andWhere('t.appeal = :appeal')
            ->setParameter('userId', $sessionToken->getUserId())
            ->setParameter('taskType', $taskType->asString())
            ->setParameter('testAttempt', $testAttempt)
            ->setParameter('appeal', $sessionToken->isAppeal());

        if ($unscoredOnly) {
            $queryBuilder
                ->andWhere('t.status != :statusSubmitted')
                ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED);
        }

        return new TaskCollection(
            $queryBuilder->getQuery()->getResult()
        );
    }

    private function createItemTaskQueryBuilder(string $tenantId): QueryBuilder
    {
        return $this->createQueryBuilder(self::DQL_ALIAS_TASK, sprintf('%s.id', self::DQL_ALIAS_TASK))
            ->innerJoin(
                sprintf('%s.itemAttempt', self::DQL_ALIAS_TASK), self::DQL_ALIAS_ITEM_ATTEMPT,
                Join::WITH,
                sprintf('%s.current = :itemAttemptCurrent', self::DQL_ALIAS_ITEM_ATTEMPT))
            ->innerJoin(sprintf('%s.item', self::DQL_ALIAS_ITEM_ATTEMPT), self::DQL_ALIAS_ITEM)
            ->where(sprintf('%s.tenantId = :tenantId', self::DQL_ALIAS_ITEM))
            ->andWhere(sprintf('%s.sessionTokenId IS NOT NULL', self::DQL_ALIAS_TASK))
            ->andWhere(sprintf('%s.status != :statusCancelled', self::DQL_ALIAS_TASK))
            ->setParameter('tenantId', $tenantId)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('itemAttemptCurrent',true)
            ;
    }

    private function createTestTaskQueryBuilder(string $tenantId): QueryBuilder
    {
        return $this->createQueryBuilder(self::DQL_ALIAS_TASK, sprintf('%s.id', self::DQL_ALIAS_TASK))
            ->innerJoin(
                sprintf('%s.testAttempt', self::DQL_ALIAS_TASK), self::DQL_ALIAS_TEST_ATTEMPT,
                Join::WITH,
                sprintf('%s.current = :testAttemptCurrent', self::DQL_ALIAS_TEST_ATTEMPT))
            ->innerJoin(sprintf('%s.test', self::DQL_ALIAS_TEST_ATTEMPT), self::DQL_ALIAS_TEST)
            ->where(sprintf('%s.tenantId = :tenantId', self::DQL_ALIAS_TEST))
            ->andWhere(sprintf('%s.sessionTokenId IS NOT NULL', self::DQL_ALIAS_TASK))
            ->andWhere(sprintf('%s.status != :statusCancelled', self::DQL_ALIAS_TASK))
            ->setParameter('tenantId', $tenantId)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('testAttemptCurrent',true);
    }

    private function applyCriteria(
        TaskListQueryCriteria $criteria,
        QueryBuilder $queryBuilder,
        bool $filterOnly = false
    ): void {
        $this->queryCriteriaBuilder->buildParameters($criteria, $queryBuilder);
        if ($filterOnly) {
            return;
        }

        $this->queryCriteriaBuilder->buildOrdering($criteria, $queryBuilder);
        $this->queryCriteriaBuilder->buildLimit($criteria, $queryBuilder);
    }

    public function unassignAllFromTheUser(string $userId): void
    {
        $queryBuilder = $this->createQueryBuilder('t');
        $queryBuilder
            ->update()
            ->set('t.sessionTokenId', 'NULL')
            ->where('t.userId = :userId')
            ->setParameter('userId', $userId)
            ->getQuery()
            ->execute();
    }

    public function findFirstUnscoredItemTaskForSessionId(SessionTokenId $sessionTokenId): Task
    {
        try {
            return $this->createQueryBuilder('t')
                ->join('t.itemAttempt', 'ia')
                ->join('ia.item', 'i')
                ->where('t.sessionTokenId = :sessionTokenId')
                ->setParameter('sessionTokenId', $sessionTokenId->asString())
                ->addOrderBy('t.orderNumber')
                ->setMaxResults(1)
                ->getQuery()
                ->getSingleResult();

        } catch (NonUniqueResultException|NoResultException $exception) {
            throw TaskNotFoundException::fromFindFirstUnscoredTaskForSessionId($sessionTokenId);
        }
    }

    public function findFirstUnscoredTestTaskForSessionId(SessionTokenId $sessionTokenId): Task
    {
        try {
            return $this->createQueryBuilder('t')
                ->join('t.testAttempt', 'ta')
                ->join('ta.test', 'tst')
                ->where('t.sessionTokenId = :sessionTokenId')
                ->setParameter('sessionTokenId', $sessionTokenId->asString())
                ->setMaxResults(1)
                ->getQuery()
                ->getSingleResult();

        } catch (NonUniqueResultException|NoResultException $exception) {
            throw TaskNotFoundException::fromFindFirstUnscoredTaskForSessionId($sessionTokenId);
        }
    }

    public function countAllByItemAttemptsAndUserIdAndTaskType(
        ItemAttemptCollection $itemAttempts,
        string $userId,
        TaskType $taskType,
        bool $isReadOnly = false): int
    {
        $query = $this->createQueryBuilder('t')
            ->select('count(t)')
            ->where('t.userId = :userId')
            ->andWhere('t.itemAttempt in (:itemAttempts)')
            ->setParameter('userId', $userId)
            ->setParameter('itemAttempts', $itemAttempts->getItemAttemptIds());

        if (!$isReadOnly) {
            $query->andWhere('t.type = :type')
                ->setParameter('type', $taskType->asString());
        }

        return $query->getQuery()->getSingleScalarResult();
    }

    public function countAllByTestAttemptsAndUserIdAndTaskType(TestAttemptCollection $testAttempts, string $userId, TaskType $taskType): int
    {
        return $this->createQueryBuilder('t')
            ->select('count(t)')
            ->where('t.userId = :userId')
            ->andWhere('t.type = :type')
            ->andWhere('t.testAttempt in (:testAttempts)')
            ->setParameter('userId', $userId)
            ->setParameter('type', $taskType->asString())
            ->setParameter('testAttempts', $testAttempts->getTestAttemptIds())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findAllByDeliveryExecutionIdAndScorer(string $username, string $taoDeliveryExecutionId): array
    {
        $queryBuilder = $this->createQueryBuilder('t');
        return $queryBuilder
            ->leftJoin('t.testAttempt', 'ta')
            ->leftJoin('t.itemAttempt', 'ia')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->andWhere(
                $queryBuilder->expr()->andX(
                    $queryBuilder->expr()->orX(
                        'ta IS NULL',
                        'ta.taoDeliveryExecutionId = :taoDeliveryExecutionId'
                    ),
                    $queryBuilder->expr()->orX(
                        'ia IS NULL',
                        'ia.taoDeliveryExecutionId = :taoDeliveryExecutionId'
                    )
                )
            )
            ->setParameter('userId', $username)
            ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
            ->getQuery()
            ->getResult();
    }

    public function bulkInsertFromItemTasks(TaskCollection $tasks): void
    {
        if (0 === $tasks->count()) {
            return;
        }

        $entityManager = $this->getEntityManager();
        $connection = $entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $metadata = $entityManager->getClassMetadata(Task::class);

        $tableName = $metadata->getTableName();

        $idColumn = $metadata->getColumnName('id');
        $userIdColumn = $metadata->getColumnName('userId');
        $sessionTokenIdColumn = $metadata->getColumnName('sessionTokenId');
        $statusColumn = $metadata->getColumnName('status');
        $typeColumn = $metadata->getColumnName('type');
        $sourceColumn = $metadata->getColumnName('source');
        $createdAtColumn = $metadata->getColumnName('createdAt');
        $scoredAtColumn = $metadata->getColumnName('scoredAt');
        $submittedAtColumn = $metadata->getColumnName('submittedAt');
        $noteColumn = $metadata->getColumnName('note');
        $bookmarkedColumn = $metadata->getColumnName('bookmarked');
        $orderNumberColumn = $metadata->getColumnName('orderNumber');
        $highlightsColumn = $metadata->getColumnName('highlights');
        $taskScoresColumn = $metadata->getColumnName('taskScores');
        $appealColumn = $metadata->getColumnName('appeal');

        $itemAttemptMapping = $metadata->getAssociationMapping('itemAttempt');
        $testAttemptMapping = $metadata->getAssociationMapping('testAttempt');

        $itemAttemptColumn = $itemAttemptMapping['joinColumns'][0]['name'];
        $testAttemptColumn = $testAttemptMapping['joinColumns'][0]['name'];

        $columns = [
            $idColumn,
            $userIdColumn,
            $sessionTokenIdColumn,
            $statusColumn,
            $typeColumn,
            $sourceColumn,
            $createdAtColumn,
            $scoredAtColumn,
            $submittedAtColumn,
            $noteColumn,
            $bookmarkedColumn,
            $orderNumberColumn,
            $highlightsColumn,
            $taskScoresColumn,
            $appealColumn,
            $itemAttemptColumn,
            $testAttemptColumn,
        ];

        $placeholdersPerRow = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        $valuesSqlParts = [];
        $params = [];
        $types = [];

        foreach ($tasks->getValues() as $task) {
            if (!$task instanceof Task) {
                continue;
            }

            // Only handle item-attempt based tasks here
            if (null === $task->getItemAttemptId()) {
                continue;
            }

            $valuesSqlParts[] = $placeholdersPerRow;

            $params[] = $this->ensureTaskId($task);
            $types[] = $metadata->getTypeOfField('id');

            $params[] = $task->getUserId();
            $types[] = $metadata->getTypeOfField('userId');

            $params[] = $task->getSessionTokenId();
            $types[] = $metadata->getTypeOfField('sessionTokenId');

            $params[] = $task->getStatus();
            $types[] = $metadata->getTypeOfField('status');

            $params[] = $task->getType()->asString();
            $types[] = $metadata->getTypeOfField('type');

            $params[] = $task->getSource();
            $types[] = $metadata->getTypeOfField('source');

            $params[] = $task->getCreatedAt();
            $types[] = $metadata->getTypeOfField('createdAt');

            $params[] = $task->getScoredAt();
            $types[] = $metadata->getTypeOfField('scoredAt');

            $params[] = $task->getSubmittedAt();
            $types[] = $metadata->getTypeOfField('submittedAt');

            $params[] = $task->getNote();
            $types[] = $metadata->getTypeOfField('note');

            $params[] = $task->isBookmarked();
            $types[] = $metadata->getTypeOfField('bookmarked');

            $params[] = $task->getOrderNumber();
            $types[] = $metadata->getTypeOfField('orderNumber');

            $params[] = $task->getHighlights();
            $types[] = $metadata->getTypeOfField('highlights');

            $params[] = $task->getTaskScores();
            $types[] = $metadata->getTypeOfField('taskScores');

            $params[] = $task->isAppeal();
            $types[] = $metadata->getTypeOfField('appeal');

            $params[] = $task->getItemAttemptId();
            $types[] = 'string';

            $params[] = null;
            $types[] = 'string';
        }

        if (empty($valuesSqlParts)) {
            return;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES %s',
            $platform->quoteIdentifier($tableName),
            implode(', ', array_map([$platform, 'quoteIdentifier'], $columns)),
            implode(', ', $valuesSqlParts)
        );

        $connection->executeStatement($sql, $params, $types);
    }

    public function bulkInsertFromTestTasks(TaskCollection $tasks): void
    {
        if (0 === $tasks->count()) {
            return;
        }

        $entityManager = $this->getEntityManager();
        $connection = $entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $metadata = $entityManager->getClassMetadata(Task::class);

        $tableName = $metadata->getTableName();

        $idColumn = $metadata->getColumnName('id');
        $userIdColumn = $metadata->getColumnName('userId');
        $sessionTokenIdColumn = $metadata->getColumnName('sessionTokenId');
        $statusColumn = $metadata->getColumnName('status');
        $typeColumn = $metadata->getColumnName('type');
        $sourceColumn = $metadata->getColumnName('source');
        $createdAtColumn = $metadata->getColumnName('createdAt');
        $scoredAtColumn = $metadata->getColumnName('scoredAt');
        $submittedAtColumn = $metadata->getColumnName('submittedAt');
        $noteColumn = $metadata->getColumnName('note');
        $bookmarkedColumn = $metadata->getColumnName('bookmarked');
        $orderNumberColumn = $metadata->getColumnName('orderNumber');
        $highlightsColumn = $metadata->getColumnName('highlights');
        $taskScoresColumn = $metadata->getColumnName('taskScores');
        $appealColumn = $metadata->getColumnName('appeal');

        $itemAttemptMapping = $metadata->getAssociationMapping('itemAttempt');
        $testAttemptMapping = $metadata->getAssociationMapping('testAttempt');

        $itemAttemptColumn = $itemAttemptMapping['joinColumns'][0]['name'];
        $testAttemptColumn = $testAttemptMapping['joinColumns'][0]['name'];

        $columns = [
            $idColumn,
            $userIdColumn,
            $sessionTokenIdColumn,
            $statusColumn,
            $typeColumn,
            $sourceColumn,
            $createdAtColumn,
            $scoredAtColumn,
            $submittedAtColumn,
            $noteColumn,
            $bookmarkedColumn,
            $orderNumberColumn,
            $highlightsColumn,
            $taskScoresColumn,
            $appealColumn,
            $itemAttemptColumn,
            $testAttemptColumn,
        ];

        $placeholdersPerRow = '(' . implode(', ', array_fill(0, count($columns), '?')) . ')';

        $valuesSqlParts = [];
        $params = [];
        $types = [];

        foreach ($tasks->getValues() as $task) {
            if (!$task instanceof Task) {
                continue;
            }

            // Only handle test-attempt based tasks here
            if (null === $task->getTestAttemptId()) {
                continue;
            }

            $valuesSqlParts[] = $placeholdersPerRow;

            $params[] = $this->ensureTaskId($task);
            $types[] = $metadata->getTypeOfField('id');

            $params[] = $task->getUserId();
            $types[] = $metadata->getTypeOfField('userId');

            $params[] = $task->getSessionTokenId();
            $types[] = $metadata->getTypeOfField('sessionTokenId');

            $params[] = $task->getStatus();
            $types[] = $metadata->getTypeOfField('status');

            $params[] = $task->getType()->asString();
            $types[] = $metadata->getTypeOfField('type');

            $params[] = $task->getSource();
            $types[] = $metadata->getTypeOfField('source');

            $params[] = $task->getCreatedAt();
            $types[] = $metadata->getTypeOfField('createdAt');

            $params[] = $task->getScoredAt();
            $types[] = $metadata->getTypeOfField('scoredAt');

            $params[] = $task->getSubmittedAt();
            $types[] = $metadata->getTypeOfField('submittedAt');

            $params[] = $task->getNote();
            $types[] = $metadata->getTypeOfField('note');

            $params[] = $task->isBookmarked();
            $types[] = $metadata->getTypeOfField('bookmarked');

            $params[] = $task->getOrderNumber();
            $types[] = $metadata->getTypeOfField('orderNumber');

            $params[] = $task->getHighlights();
            $types[] = $metadata->getTypeOfField('highlights');

            $params[] = $task->getTaskScores();
            $types[] = $metadata->getTypeOfField('taskScores');

            $params[] = $task->isAppeal();
            $types[] = $metadata->getTypeOfField('appeal');

            $params[] = null;
            $types[] = 'string';

            $params[] = $task->getTestAttemptId();
            $types[] = 'string';
        }

        if (empty($valuesSqlParts)) {
            return;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES %s',
            $platform->quoteIdentifier($tableName),
            implode(', ', array_map([$platform, 'quoteIdentifier'], $columns)),
            implode(', ', $valuesSqlParts)
        );

        $connection->executeStatement($sql, $params, $types);
    }

    private function ensureTaskId(Task $task): string
    {
        try {
            return $task->getId()->asString();
        } catch (EntityIdIsNotSetException $exception) {
            $id = (string) Ulid::generate();

            static $idProperty = null;
            if (null === $idProperty) {
                $idProperty = new \ReflectionProperty(\App\Domain\Entity\AbstractEntity::class, 'id');
                $idProperty->setAccessible(true);
            }

            $idProperty->setValue($task, $id);

            return $id;
        }
    }

    public function hasTasksForDeliveryExecutionIdsAndScorer(string $username, array $taoDeliveryExecutionIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('t');

        try {
            $queryBuilder
                ->select('count(t)')
                ->leftJoin('t.testAttempt', 'ta')
                ->leftJoin('t.itemAttempt', 'ia')
                ->where('t.userId = :userId')
                ->andWhere(
                    $queryBuilder->expr()->andX(
                        $queryBuilder->expr()->orX(
                            'ta IS NULL',
                            $queryBuilder->expr()->in('ta.taoDeliveryExecutionId', ':taoDeliveryExecutionIds'),
                        ),
                        $queryBuilder->expr()->orX(
                            'ia IS NULL',
                            $queryBuilder->expr()->in('ia.taoDeliveryExecutionId', ':taoDeliveryExecutionIds'),
                        )
                    )
                )
                ->setParameter('userId', $username)
                ->setParameter('taoDeliveryExecutionIds', $taoDeliveryExecutionIds)
                ->getQuery()
                ->getSingleScalarResult();

        } catch (NoResultException $exception) {
            return false;
        }

        return true;
    }

    public function hasTasksForDeliveryIdsAndTestTakerIdsAndScorer(string $username, array $taoDeliveryIds, array $taoTestTakerIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('t');

        try {
             $queryBuilder
                 ->select('count(t)')
                ->leftJoin('t.testAttempt', 'ta')
                ->join('ta.test', 'tst')
                ->leftJoin('t.itemAttempt', 'ia')
                ->join('ia.item', 'i')
                ->where('t.userId = :userId')
                ->andWhere(
                    $queryBuilder->expr()->andX(
                        $queryBuilder->expr()->orX(
                            'ta IS NULL',
                            $queryBuilder->expr()->andX(
                                $queryBuilder->expr()->in('ta.taoTestTakerId', ':taoTestTakerIds'),
                                $queryBuilder->expr()->in('tst.taoDeliveryId', ':taoDeliveryIds')
                            ),
                        ),
                        $queryBuilder->expr()->orX(
                            'ia IS NULL',
                            $queryBuilder->expr()->andX(
                                $queryBuilder->expr()->in('ia.taoTestTakerId', ':taoTestTakerIds'),
                                $queryBuilder->expr()->in('i.taoDeliveryId', ':taoDeliveryIds')
                            ),
                        )
                    )
                )
                ->setParameter('userId', $username)
                ->setParameter('taoDeliveryIds', $taoDeliveryIds)
                ->setParameter('taoTestTakerIds', $taoTestTakerIds)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (NoResultException $exception) {
            return false;
        }

        return true;
    }
}
