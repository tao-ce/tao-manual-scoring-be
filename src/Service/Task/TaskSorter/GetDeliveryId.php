<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\TaskSorter;

use App\Domain\Entity\SessionToken;
use App\Domain\Exception\TaskSorterException;
use App\Repository\ItemAttemptRepository;
use App\Repository\TestAttemptRepository;

class GetDeliveryId
{
    private const DATA_DELIVERY_IDS = 'deliveryIds';
    private const DATA_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';

    public function __construct(
        private readonly ItemAttemptRepository $itemAttemptRepository,
        private readonly TestAttemptRepository $testAttemptRepository
    ) { }
    public function getDeliverIdsFlipped(SessionToken $sessionToken): array
    {
        $deliveryIds = $this->getDeliveryIdsFromSessionToken($sessionToken);

        if (0 === count($deliveryIds)) {
            throw TaskSorterException::unableToSortWithoutDeliveryIds();
        }

        return array_flip($deliveryIds);
    }

    private function getDeliveryIdsFromSessionToken(SessionToken $sessionToken): array
    {
        $deliveryExecutionIds = $sessionToken->getDatum(self::DATA_DELIVERY_EXECUTION_IDS);
        $deliveryIds = [];

        if (null !== $deliveryExecutionIds) {

            if ($sessionToken->isScoringModeItem() || $sessionToken->isScoringModeAll()) {
                $deliveryIds = array_merge($deliveryIds, $this->itemAttemptRepository->findDeliveryIdsByDeliveryExecutionIds($deliveryExecutionIds));
            }

            if ($sessionToken->isScoringModeTest() || $sessionToken->isScoringModeAll()) {
                $deliveryIds = array_merge($deliveryIds, $this->testAttemptRepository->findDeliveryIdsByDeliveryExecutionIds($deliveryExecutionIds));
            }

            return $deliveryIds;
        }

        return $sessionToken->getDatum(self::DATA_DELIVERY_IDS) ?? [];
    }
}
