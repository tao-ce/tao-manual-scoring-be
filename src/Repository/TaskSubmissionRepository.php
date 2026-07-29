<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\TaskSubmission;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class TaskSubmissionRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TaskSubmission::class);
    }

    public function findAllSubmissionByDeliveryExecutionId(string $taoDeliveryExecutionId): array
    {
        return $this
            ->createQueryBuilder('ts')
            ->join('ts.task', 't')
            ->join('t.itemAttempt', 'ia')
            ->join('ia.item', 'i')
            ->where('ia.current = :isCurrent')
            ->andWhere('ia.taoDeliveryExecutionId = :taoDeliveryExecutionId')
            ->setParameter('isCurrent', true)
            ->setParameter('taoDeliveryExecutionId', $taoDeliveryExecutionId)
            ->getQuery()
            ->getResult();
    }

	public function createDeliveryExecutionIdsBySubmittedAtRangeChunkQueryBuilder(string $fromDateTime, string $untilDateTime, int $page, int $chunkSize): QueryBuilder
	{
		return $this
			->createQueryBuilder('ts')
			->select('ia.taoDeliveryExecutionId')
			->join('ts.task', 't')
			->join('t.itemAttempt', 'ia')
			->where('ia.current = :isCurrent')
			->andWhere('ts.submittedAt >= :fromDateTime')
			->andWhere('ts.submittedAt <= :untilDateTime')
			->groupBy('ia.taoDeliveryExecutionId')
			->orderBy('ia.taoDeliveryExecutionId', 'ASC')
			->setParameter('isCurrent', true)
			->setParameter('fromDateTime', $fromDateTime)
			->setParameter('untilDateTime', $untilDateTime)
			->setFirstResult($page * $chunkSize)
			->setMaxResults($chunkSize);
	}

	public function createTaskSubmissionsByDeliveryExecutionIdsQueryBuilder(array $deliveryExecutionIds): QueryBuilder
	{
		return $this
			->createQueryBuilder('ts')
			->join('ts.task', 't')
			->join('t.itemAttempt', 'ia')
			->join('ia.item', 'i')
			->addSelect('t')
			->addSelect('ia')
			->addSelect('i')
			->where('ia.current = :isCurrent')
			->andWhere('ia.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
			->setParameter('isCurrent', true)
			->setParameter('deliveryExecutionIds', $deliveryExecutionIds);
	}
}
