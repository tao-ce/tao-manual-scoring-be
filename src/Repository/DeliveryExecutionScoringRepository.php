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
 * @method DeliveryExecutionScoring|null findOneBy(array $criteria, array $orderBy = null)
 */
class DeliveryExecutionScoringRepository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryExecutionScoring::class);
    }

    /** @throws DeliveryExecutionScoringNotFoundException */
    public function findByTaoDeliveryExecutionIdAndUserId(string $taoDeliveryExecutionId, string $userId): DeliveryExecutionScoring
    {
        $deliveryExecutionScoring = $this->findOneBy([
            'taoDeliveryExecutionId' => $taoDeliveryExecutionId,
            'userId' => $userId,
        ]);

        if (null === $deliveryExecutionScoring) {
            throw DeliveryExecutionScoringNotFoundException::fromFindByTaoDeliveryExecutionIdAndUserId($taoDeliveryExecutionId, $userId);
        }

        return $deliveryExecutionScoring;
    }
}
