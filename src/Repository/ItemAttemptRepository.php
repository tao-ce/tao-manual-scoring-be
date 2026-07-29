<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\ItemAttemptNotFoundException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

class ItemAttemptRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ItemAttempt::class);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countByUserAndDelivery(User $user, string $taoDeliveryId): int
    {
        $queryBuilder = $this->createQueryBuilder('ia');
        $queryBuilder
            ->select('COUNT(distinct ia)')
            ->join('ia.tasks', 't', Join::WITH, 't.status != :statusCancelled and t.sessionTokenId IS NOT NULL and t.userId = :userId')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('i.taoDeliveryId = :taoDeliveryId')
            ->setParameter('itemAttemptCurrent', true)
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

        $queryBuilder = $this->createQueryBuilder('ia');
        $queryBuilder
            ->select('i.taoDeliveryId AS deliveryId', 'COUNT(DISTINCT ia) AS cnt')
            ->join('ia.tasks', 't', Join::WITH, 't.status != :statusCancelled AND t.sessionTokenId IS NOT NULL AND t.userId = :userId')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('i.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('statusCancelled', Task::STATUS_CANCELLED)
            ->setParameter('userId', $user->getUsername())
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('taoDeliveryIds', $taoDeliveryIds)
            ->groupBy('i.taoDeliveryId');

        $rows = $queryBuilder->getQuery()->getScalarResult();

        $result = array_fill_keys($taoDeliveryIds, 0);
        foreach ($rows as $row) {
            $result[$row['deliveryId']] = (int) $row['cnt'];
        }

        return $result;
    }

    public function findAllByIds(array $itemAttemptIds): ItemAttemptCollection
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->where('ia.id IN (:itemAttemptIds)')
            ->setParameter('itemAttemptIds', $itemAttemptIds);

        return new ItemAttemptCollection($queryBuilder->getQuery()->getResult());
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasItemAttemptsForDeliveryIdsAndTestTakerIds(array $taoDeliveryIds, array $testTakerIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->select('COUNT(ia)')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('i.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('taoDeliveryIds', $taoDeliveryIds);


        return 0 !== (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @param array $testTakerIds
     * @return ItemAttemptCollection
     */
    public function findAllByTaoTestTakerIds(array $testTakerIds): ItemAttemptCollection
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->where('ia.taoTestTakerId IN (:testTakerIds)')
            ->setParameter('testTakerIds', $testTakerIds);

        return new ItemAttemptCollection($queryBuilder->getQuery()->getResult());
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countItemAttemptsForDeliveryIdsAndTestTakerIds(array $taoDeliveryIds, array $testTakerIds): int
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->select('COUNT(ia)')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('i.taoDeliveryId IN (:taoDeliveryIds)')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('taoDeliveryIds', $taoDeliveryIds);


        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function hasItemAttemptsForDeliveryExecutionIds(array $taoDeliveryExecutionIds): bool
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->select('COUNT(ia)')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoDeliveryExecutionId IN (:taoDeliveryExecutionIds)')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('taoDeliveryExecutionIds', $taoDeliveryExecutionIds);

        return 0 !== (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function countItemAttemptsForDeliveryExecutionIds(array $taoDeliveryExecutionIds): int
    {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->select('COUNT(ia)')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoDeliveryExecutionId IN (:taoDeliveryExecutionIds)')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('taoDeliveryExecutionIds', $taoDeliveryExecutionIds);

        return (int)$queryBuilder->getQuery()->getSingleScalarResult();
    }

    /**
     * @return ItemAttempt[]
     */
    public function findAllByTaoDeliveryExecutionId(string $taoDeliveryExecutionId, int $attempt): array
    {
        $itemAttempts = $this->findBy([
            'taoDeliveryExecutionId' => $taoDeliveryExecutionId,
            'attempt' => $attempt
        ]);

        if (empty($itemAttempts)) {
            throw ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionId($taoDeliveryExecutionId, $attempt);
        }

        return $itemAttempts;
    }

    public function findAllByTaoDeliveryExecutionIdsAndTenant(
        array $taoDeliveryExecutionIds,
        string $tenantId,
        ?string $scoringCategory = null
    ): ItemAttemptCollection {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
            ->andWhere('i.tenantId = :tenantId')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('deliveryExecutionIds', $taoDeliveryExecutionIds)
            ->setParameter('tenantId', $tenantId);

        if (!empty($scoringCategory)) {
            $queryBuilder->andWhere('i.category = :scoringCategory')
                ->setParameter('scoringCategory', $scoringCategory);
        }

        $itemAttempts = $queryBuilder->getQuery()->getResult();

        if (empty($itemAttempts)) {
            throw ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionIds($taoDeliveryExecutionIds);
        }

        return new ItemAttemptCollection($itemAttempts);
    }

    public function findAllByTaoDeliveryIdsAndTaoTestTakerIdsAndTenant(
        array $deliveryIds,
        array $testTakerIds,
        string $tenantId,
        ?string $scoringCategory = null
    ): ItemAttemptCollection {
        $queryBuilder = $this->createQueryBuilder('ia')
            ->join('ia.item', 'i')
            ->where('ia.current = :itemAttemptCurrent')
            ->andWhere('ia.taoTestTakerId IN (:testTakerIds)')
            ->andWhere('i.taoDeliveryId IN (:deliveryIds)')
            ->andWhere('i.tenantId = :tenantId')
            ->setParameter('itemAttemptCurrent', true)
            ->setParameter('deliveryIds', $deliveryIds)
            ->setParameter('testTakerIds', $testTakerIds)
            ->setParameter('tenantId', $tenantId);

        if (!empty($scoringCategory)) {
            $queryBuilder->andWhere('i.category = :scoringCategory')
                ->setParameter('scoringCategory', $scoringCategory);
        }

        $itemAttempts = $queryBuilder->getQuery()->getResult();

        if (empty($itemAttempts)) {
            throw ItemAttemptNotFoundException::fromFindByTaoDeliveryIdsAndTaoTestTakerIds($deliveryIds, $testTakerIds);
        }

        return new ItemAttemptCollection($itemAttempts);
    }

    public function findCurrentItemAttemptByOldItemAttempt(ItemAttempt $oldItemAttempt): ItemAttempt
    {
        $itemAttempt = $this->findOneBy([
            'taoDeliveryExecutionId' => $oldItemAttempt->getTaoDeliveryExecutionId(),
            'item' => $oldItemAttempt->getItem(),
            'current' => true
        ]);

        if (null === $itemAttempt) {
            throw ItemAttemptNotFoundException::fromFindCurrentItemAttemptByOldItemAttempt($oldItemAttempt);
        }

        return $itemAttempt;
    }

    public function findAllCurrentForPreviousAttempts(string $taoDeliveryExecutionId, int $currentAttempt): ItemAttemptCollection
    {
        $qb = $this->createQueryBuilder('ia');

        return new ItemAttemptCollection(
            $qb
                ->where('ia.current = :isCurrent')
                ->andWhere('ia.taoDeliveryExecutionId = :taoDeliveryExecutionId')
                ->andWhere($qb->expr()->lt('ia.attempt',':currentAttempt'))
                ->setParameter('isCurrent', true)
                ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
                ->setParameter('currentAttempt', $currentAttempt)
                ->getQuery()
                ->getResult()
        );
    }

    public function getAllTaoDeliveryExecutionIdsByDeliveryId(string $deliveryId): array
    {
        return $this->createQueryBuilder('ia')
            ->select('ia.taoDeliveryExecutionId')
            ->distinct()
            ->join('ia.item', 'i')
            ->join('i.delivery', 'd')
            ->where('d.taoDeliveryId = :deliveryId')
            ->setParameter('deliveryId',$deliveryId)
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findDeliveryIdsByDeliveryExecutionIds(array $deliveryExecutionIds): array
    {
        if(empty($deliveryExecutionIds)) {
            return [];
        }

        return $this->createQueryBuilder('ia')
            ->select('i.taoDeliveryId')
            ->join('ia.item', 'i')
            ->where('ia.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
            ->distinct()
            ->setParameter('deliveryExecutionIds', $deliveryExecutionIds)
            ->getQuery()
            ->getSingleColumnResult();
    }
}
