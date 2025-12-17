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
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\Id\TaskId;
use App\Domain\ValueObject\TaskType;
use App\Factory\WorkProgressPerTaskTypeFactory;
use App\Model\WorkProgressPerTaskType;
use App\Repository\Query\Builder\QueryCriteriaBuilder;
use App\Repository\Query\TaskListQueryCriteria;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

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

    public function __construct(
        ManagerRegistry $registry,
        private readonly QueryCriteriaBuilder $queryCriteriaBuilder
    ) {
        parent::__construct($registry, Task::class);
    }

    public function findById(TaskId $taskId, string $tenantId): Task
    {
        try {
            return $this->createQueryBuilder('t')
                ->join('t.itemAttempt', 'ia')
                ->join('ia.item', 'i')
                ->where('t.id = :taskId')
                ->andWhere('i.tenantId = :tenantId')
                ->setParameter('taskId', $taskId->asString())
                ->setParameter('tenantId', $tenantId)
                ->getQuery()
                ->getSingleResult();
        } catch (NoResultException|NonUniqueResultException $exception) {
            throw TaskNotFoundException::fromFindById($taskId, $tenantId);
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

    public function deliveryProgressByUser(string $taoDeliveryId, User $user): WorkProgressPerTaskType
    {
        $queryBuilder = $this->createQueryBuilder('t')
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

        $this->selectStatusCounters($queryBuilder);

        return WorkProgressPerTaskTypeFactory::create(
            $queryBuilder->getQuery()->getArrayResult()
        );
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByUserAndItem(User $user, Item $item, string ...$statuses): int
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select('count(t)')
            ->join('t.itemAttempt', 'ia')
            ->where('t.userId = :userId')
            ->andWhere('ia.item = :item')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('item', $item);

        if (!empty($statuses)) {
            $queryBuilder
                ->andWhere('t.status IN (:statuses)')
                ->setParameter('statuses', $statuses);
        }

        return (int)$queryBuilder
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByUserItemAndBookmarked(User $user, Item $item): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('count(t)')
            ->join('t.itemAttempt', 'ia',Join::WITH , 'ia.current = :itemAttemptCurrent')
            ->where('t.status != :statusCancelled')
            ->andWhere('t.userId = :userId')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->andWhere('t.bookmarked = :bookmarked')
            ->andWhere('ia.item = :item')
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('bookmarked', true)
            ->setParameter('item', $item)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByUserItemAndUnscored(User $user, Item $item): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('count(t)')
            ->join('t.itemAttempt', 'ia', Join::WITH, 'ia.current = :itemAttemptCurrent')
            ->where('t.userId = :userId')
            ->andWhere('t.sessionTokenId IS NOT NULL')
            ->andWhere('t.status = :status')
            ->andWhere('ia.item = :item')
            ->setParameter('userId', $user->getUsername())
            ->setParameter('status', Task::STATUS_UNSCORED)
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('item', $item)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findAllToBeSubmittedUserLti(User $user, string $taskType, string $tenantId): TaskCollection
    {
        return new TaskCollection(
            $this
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
                ->getResult()
        );
    }

    public function findAllToBeSubmittedByDeliveryExecutionId(string $taoDeliveryExecutionId, string $taskType = null): TaskCollection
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
        $queryBuilder = $this->createTaskQueryBuilder($criteria->getTenantId())
            ->select(sprintf('COUNT(%s)', self::DQL_ALIAS_TASK));

        $this->applyCriteria($criteria, $queryBuilder, true);

        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function findByCriteria(TaskListQueryCriteria $criteria): TaskCollection
    {
        $queryBuilder = $this->createTaskQueryBuilder($criteria->getTenantId());

        $this->applyCriteria($criteria, $queryBuilder);

        $task = $criteria->getTask();
        if (null !== $task) {
            $offset = $this->evaluateOffset($task, $queryBuilder);
            if (null !== $offset) {
                $queryBuilder->setFirstResult($offset);
                $criteria->setOffset($offset); // @todo SOLID violated.
            }
        }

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
    public function findCancelledByUserAndSession(string $userId, string $sessionTokenId): array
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
    public function getAssigneeTasksWithUserLti(Task $task, User $user): TaskCollection
    {
        return new TaskCollection(
            $this
                ->createQueryBuilder('t', 't.id')
                ->select('partial t.{id,status}')
                ->where('t.userId = :userId')
                ->andWhere('t.sessionTokenId = :sessionTokenId')
                ->andWhere('t.status != :submittedStatus')
                ->andWhere('t.type = :taskType')
                ->setParameter('userId', $user->getUsername())
                ->setParameter('sessionTokenId', $task->getSessionTokenId())
                ->setParameter('submittedStatus', Task::STATUS_SUBMITTED)
                ->setParameter('taskType', $task->getType()->asString())
                ->leftJoin('t.itemAttempt', 'ia')
                ->join('ia.item', 'i')
                ->addOrderBy('t.orderNumber', 'ASC')
                ->getQuery()
                ->getResult()
        );
    }

    public function findLinkedTasks(Task $task): TaskCollection
    {
        return new TaskCollection(
            $this
                ->createQueryBuilder('t')
                ->where('t != :task')
                ->andWhere('t.status = :statusSubmitted')
                ->andWhere('t.itemAttempt = :itemAttempt')
                ->setParameter('task', $task)
                ->setParameter('itemAttempt', $task->getItemAttempt())
                ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
                ->setMaxResults(1)
                ->orderBy('t.submittedAt', 'DESC')
                ->getQuery()
                ->getResult()
        );
    }

    /**
     * @return Task[]
     */
    public function findAllByItemAttempt(ItemAttempt $itemAttempt): array
    {
        return $this->findBy([
            'itemAttempt' => $itemAttempt,
        ]);
    }

    public function countAllByItemAttemptAndUserIdAndTaskType(ItemAttempt $itemAttempt, string $userId, TaskType $taskType): int
    {
        return $this->count([
            'itemAttempt' => $itemAttempt,
            'userId'    => $userId,
            'type' => $taskType->asString()
        ]);
    }

    public function findAllByItemAttemptAndUserIdAndTaskType(
        ItemAttempt $itemAttempt,
        string $userId,
        TaskType $taskType,
        ?bool $unscoredOnly = false
    ): TaskCollection
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->where('t.userId = :userId')
            ->andWhere('t.type = :taskType')
            ->andWhere('t.itemAttempt = :itemAttempt')
            ->setParameter('userId', $userId)
            ->setParameter('taskType', $taskType->asString())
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

    private function createTaskQueryBuilder(string $tenantId): QueryBuilder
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

    public function findFirstUnscoredTaskForSessionId(SessionTokenId $sessionTokenId): Task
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

    public function countAllByItemAttemptsAndUserIdAndTaskType(ItemAttemptCollection $itemAttempts, string $userId, TaskType $taskType): int
    {
        return $this->createQueryBuilder('t')
            ->select('count(t)')
            ->where('t.userId = :userId')
            ->andWhere('t.type = :type')
            ->andWhere('t.itemAttempt in (:itemAttempts)')
            ->setParameter('userId', $userId)
            ->setParameter('type', $taskType->asString())
            ->setParameter('itemAttempts', $itemAttempts->getItemAttemptIds())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countReviewableTasksForDeliveryExecutionIds(array $deliveryExecutionIds): int
    {
        return $this->createQueryBuilder('t')
            ->select('count(t)')
            ->join('t.itemAttempt', 'ia')
            ->where('t.status = :statusSubmitted')
            ->andWhere('ia.taoDeliveryExecutionId in (:deliveryExecutionIds)')
            ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
            ->setParameter('deliveryExecutionIds', $deliveryExecutionIds)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countReviewableTasksForDeliveryIdsAndTestTakerIds(array $deliveryIds, array $testTakerIds): int
    {
        return $this->createQueryBuilder('t')
            ->select('count(t)')
            ->join('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->where('t.status = :statusSubmitted')
            ->andWhere('ia.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('i.taoDeliveryId IN (:deliveryIds)')
            ->setParameter('statusSubmitted', Task::STATUS_SUBMITTED)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('deliveryIds', $deliveryIds)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
