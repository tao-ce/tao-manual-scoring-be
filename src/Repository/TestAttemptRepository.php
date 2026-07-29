<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\Task;
use App\Domain\Entity\TestAttempt;
use App\Domain\Entity\User;
use App\Domain\Exception\TestAttemptNotFoundException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

class TestAttemptRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TestAttempt::class);
    }

    public function findAllByIds(array $testAttemptIds): TestAttemptCollection
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->where('ta.id IN (:testAttemptIds)')
            ->setParameter('testAttemptIds', $testAttemptIds);

        return new TestAttemptCollection($queryBuilder->getQuery()->getResult());
    }

    public function findByTaoDeliveryExecutionId(string $taoDeliveryExecutionId, int $attempt): TestAttempt
    {
        $testAttempt = $this->findOneBy([
            'taoDeliveryExecutionId' => $taoDeliveryExecutionId,
            'attempt' => $attempt
        ]);

        if (!$testAttempt) {
            throw TestAttemptNotFoundException::fromFindByTaoDeliveryExecutionId($taoDeliveryExecutionId, $attempt);
        }

        return $testAttempt;
    }

    public function findAllCurrentForPreviousAttempts(string $taoDeliveryExecutionId, int $currentAttempt): TestAttemptCollection
    {
        $qb = $this->createQueryBuilder('ta');

        return new TestAttemptCollection(
            $qb
                ->where('ta.current = :isCurrent')
                ->andWhere('ta.taoDeliveryExecutionId = :taoDeliveryExecutionId')
                ->andWhere($qb->expr()->lt('ta.attempt',':currentAttempt'))
                ->setParameter('isCurrent', true)
                ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
                ->setParameter('currentAttempt', $currentAttempt)
                ->getQuery()
                ->getResult()
        );
    }

    public function findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant(
        array $deliveryIds,
        array $testTakerIds,
        string $tenantId
    ): TestAttemptCollection {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->join('ta.test', 't')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('t.taoDeliveryId IN (:deliveryIds)')
            ->andWhere('t.tenantId = :tenantId')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('deliveryIds', $deliveryIds)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('tenantId', $tenantId);

        $testAttempts = $queryBuilder->getQuery()->getResult();

        if (empty($testAttempts)) {
            throw TestAttemptNotFoundException::fromFindByTaoDeliveryIdsAndTaoTestTakerIds($deliveryIds, $testTakerIds);
        }

        return new TestAttemptCollection($testAttempts);
    }

    public function findAllByTaoDeliveryExecutionIdsAndTenant(
        array $taoDeliveryExecutionIds,
        string $tenantId
    ): TestAttemptCollection {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->join('ta.test', 't')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
            ->andWhere('t.tenantId = :tenantId')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('deliveryExecutionIds', $taoDeliveryExecutionIds)
            ->setParameter('tenantId', $tenantId);

        $testAttempts = $queryBuilder->getQuery()->getResult();

        if (empty($testAttempts)) {
            throw TestAttemptNotFoundException::fromFindByTaoDeliveryExecutionIds($taoDeliveryExecutionIds);
        }

        return new TestAttemptCollection($testAttempts);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasTestAttemptsForDeliveryExecutionIds(array $taoDeliveryExecutionIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->select('COUNT(ta)')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoDeliveryExecutionId IN (:taoDeliveryExecutionIds)')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('taoDeliveryExecutionIds', $taoDeliveryExecutionIds);

        return 0 !== (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @param array $testTakerIds
     * @return TestAttemptCollection
     */
    public function findAllByTaoTestTakerIds(array $testTakerIds): TestAttemptCollection
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->where('ta.taoTestTakerId IN (:testTakerIds)')
            ->setParameter('testTakerIds', $testTakerIds);

        return new TestAttemptCollection($queryBuilder->getQuery()->getResult());
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasTestAttemptsForDeliveryIdsAndTestTakerIds(array $taoDeliveryIds, array $testTakerIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->select('COUNT(ta)')
            ->join('ta.test', 't')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('t.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('taoDeliveryIds', $taoDeliveryIds);


        return 0 !== (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countTestAttemptsForDeliveryExecutionIds(array $taoDeliveryExecutionIds): int
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->select('COUNT(ta)')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoDeliveryExecutionId IN (:taoDeliveryExecutionIds)')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('taoDeliveryExecutionIds', $taoDeliveryExecutionIds);

        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countTestAttemptsForDeliveryIdsAndTestTakerIds(array $taoDeliveryIds, array $testTakerIds): int
    {
        $queryBuilder = $this->createQueryBuilder('ta')
            ->select('COUNT(ta)')
            ->join('ta.test', 't')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('ta.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('t.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('taoDeliveryIds', $taoDeliveryIds);


        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function findDeliveryIdsByDeliveryExecutionIds(array $deliveryExecutionIds): array
    {
        if(empty($deliveryExecutionIds)) {
            return [];
        }

        return $this->createQueryBuilder('ta')
            ->select('t.taoDeliveryId')
            ->join('ta.test', 't')
            ->where('ta.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
            ->distinct()
            ->setParameter('deliveryExecutionIds', $deliveryExecutionIds)
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByUserAndDelivery(User $user, string $taoDeliveryId): int
    {
        $queryBuilder = $this->createQueryBuilder('ta');
        $queryBuilder
            ->select('COUNT(distinct ta)')
            ->join('ta.tasks', 't', Join::WITH, 't.status != :statusCancelled and t.sessionTokenId IS NOT NULL and t.userId = :userId')
            ->join('ta.test', 'tst')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('tst.taoDeliveryId = :taoDeliveryId')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryId', $taoDeliveryId);

        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @param string[] $taoDeliveryIds
     * @return array<string, int> Map of taoDeliveryId => count
     */
    public function countByUserAndDeliveries(User $user, array $taoDeliveryIds): array
    {
        if (empty($taoDeliveryIds)) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder('ta');
        $queryBuilder
            ->select('tst.taoDeliveryId AS deliveryId', 'COUNT(DISTINCT ta) AS cnt')
            ->join('ta.tasks', 't', Join::WITH, 't.status != :statusCancelled AND t.sessionTokenId IS NOT NULL AND t.userId = :userId')
            ->join('ta.test', 'tst')
            ->where('ta.current = :testAttemptCurrent')
            ->andWhere('tst.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('testAttemptCurrent', true)
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('taoDeliveryIds', $taoDeliveryIds)
            ->groupBy('tst.taoDeliveryId');

        $rows = $queryBuilder->getQuery()->getScalarResult();

        $result = array_fill_keys($taoDeliveryIds, 0);
        foreach ($rows as $row) {
            $result[$row['deliveryId']] = (int) $row['cnt'];
        }

        return $result;
    }
}
