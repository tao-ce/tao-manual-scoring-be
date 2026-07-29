<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method DeliveryExecutionScoring|null find($id, $lockMode = null, $lockVersion = null)
 * @method DeliveryExecutionScoring|null findOneBy(array<string, bool|string> $criteria, array<string, string> $orderBy = null)
 */
class DeliveryExecutionScoringRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryExecutionScoring::class);
    }

    /** @throws DeliveryExecutionScoringNotFoundException */
    public function findByTaoDeliveryExecutionIdAndUserId(string $taoDeliveryExecutionId, string $userId, bool $isAppeal): DeliveryExecutionScoring
    {
        $deliveryExecutionScoring = $this->findOneBy([
            'taoDeliveryExecutionId' => $taoDeliveryExecutionId,
            'userId' => $userId,
            'appeal' => $isAppeal,
        ]);

        if (null === $deliveryExecutionScoring) {
            throw DeliveryExecutionScoringNotFoundException::fromFindByTaoDeliveryExecutionIdAndUserId($taoDeliveryExecutionId, $userId);
        }

        return $deliveryExecutionScoring;
    }

    /**
     * @param string[] $taoDeliveryExecutionIds
     * @return DeliveryExecutionScoring[]
     */
    public function findByTaoDeliveryExecutionIdsAndUserId(array $taoDeliveryExecutionIds, string $userId, bool $isAppeal): array
    {
        if (empty($taoDeliveryExecutionIds)) {
            return [];
        }

        return $this->createQueryBuilder('des')
            ->where('des.taoDeliveryExecutionId IN (:deliveryExecutionIds)')
            ->andWhere('des.userId = :userId')
            ->andWhere('des.appeal = :appeal')
            ->setParameter('deliveryExecutionIds', array_values($taoDeliveryExecutionIds))
            ->setParameter('userId', $userId)
            ->setParameter('appeal', $isAppeal)
            ->getQuery()
            ->getResult();
    }

    public function isFinallyMarkAsSuspiciousOfCheating(string $taoDeliveryExecutionId, bool $isAppeal): bool
    {
        $total = $this->count([
            'taoDeliveryExecutionId' => $taoDeliveryExecutionId,
            'appeal' => $isAppeal,
            'suspicious' => true,
        ]);

        return $total >= 2;
    }
}
