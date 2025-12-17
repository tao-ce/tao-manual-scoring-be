<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\TaskSorter;

use App\Domain\Entity\SessionToken;
use App\Domain\Exception\TaskSorterException;
use App\Repository\ItemAttemptRepository;

class GetDeliveryId
{
    private const DATA_DELIVERY_IDS = 'deliveryIds';
    private const DATA_DELIVERY_EXECUTION_IDS = 'deliveryExecutionIds';

    public function __construct(
        private readonly ItemAttemptRepository $itemAttemptRepository,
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

        if (null !== $deliveryExecutionIds) {
            return $this->itemAttemptRepository->findDeliveryIdsByDeliveryExecutionIds($deliveryExecutionIds);
        }

        return $sessionToken->getDatum(self::DATA_DELIVERY_IDS) ?? [];
    }
}
