<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCache;
use Psr\Log\LoggerInterface;

readonly class DeliveryExecutionScoringGetter
{
    public function __construct(
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
        private DeliveryExecutionScoringCache $deliveryExecutionScoringCache,
        private LoggerInterface $logger,
    )
    { }

    public function getDeliveryExecutionScoringForDeliveryExecutionId(
        string $taoDeliveryExecutionId,
        string $userId,
        bool $appeal
    ): ?DeliveryExecutionScoring {
        $cacheKey = $this->getCacheKey($taoDeliveryExecutionId, $userId, $appeal);
        if ($this->deliveryExecutionScoringCache->has($cacheKey)) {
            return $this->deliveryExecutionScoringCache->get($cacheKey);
        }

        try {
            $scoring = $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId(
                $taoDeliveryExecutionId,
                $userId,
                $appeal
            );
            $this->deliveryExecutionScoringCache->set($cacheKey, $scoring);

            return $scoring;
        } catch (DeliveryExecutionScoringNotFoundException $e) {

            $this->logger->debug(
                sprintf(
                    'DeliveryExecutionScoring not found for taoDeliveryExecutionId `%s` and user `%s`',
                    $taoDeliveryExecutionId,
                    $userId
                )
            );

            $this->deliveryExecutionScoringCache->set($cacheKey, null);

            return null;
        }
    }

    /**
     * @return DeliveryExecutionScoring[]
     */
    public function getDeliveryExecutionScoringBatch(array $taoDeliveryExecutionIds, string $userId, bool $appeal): array
    {
        if (empty($taoDeliveryExecutionIds)) {
            return [];
        }

        $scorings = $this->deliveryExecutionScoringRepository
            ->findByTaoDeliveryExecutionIdsAndUserId($taoDeliveryExecutionIds, $userId, $appeal);

        $returnedIds = [];
        foreach ($scorings as $scoring) {
            $cacheKey = $this->getCacheKey($scoring->getTaoDeliveryExecutionId(), $userId, $appeal);
            $this->deliveryExecutionScoringCache->set($cacheKey, $scoring);
            $returnedIds[] = $scoring->getTaoDeliveryExecutionId();
        }

        // Cache misses as nulls to avoid repeated single lookups.
        $missingIds = array_values(array_diff($taoDeliveryExecutionIds, $returnedIds));
        foreach ($missingIds as $taoDeliveryExecutionId) {
            $cacheKey = $this->getCacheKey($taoDeliveryExecutionId, $userId, $appeal);
            $this->deliveryExecutionScoringCache->set($cacheKey, null);
        }

        return $scorings;
    }

    private function getCacheKey(string $taoDeliveryExecutionId, string $userId, bool $appeal): string
    {
        return sprintf('%s|%s|%s', $taoDeliveryExecutionId, $userId, $appeal ? '1' : '0');
    }
}
