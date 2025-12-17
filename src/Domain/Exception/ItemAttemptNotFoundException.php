<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\ItemAttempt;
use DomainException;

class ItemAttemptNotFoundException extends DomainException
{
    public static function fromFindByTaoDeliveryExecutionId(string $taoDeliveryExecutionId, int $attempt): self
    {
        return new self(
            sprintf(
                'Item Attempts with TAO Delivery Execution ID "%s" attempt number %s do not exist',
                $taoDeliveryExecutionId,
                $attempt
            )
        );
    }

    public static function fromFindByTaoDeliveryIdsAndTaoTestTakerIds(array $deliveryIds, array $testTakerIds): self
    {
        return new self(
            sprintf(
                'Item Attempts with TAO Delivery IDs [%s] and TAO Test Taker IDs [%s] do not exist',
                implode(', ', $deliveryIds),
                implode(', ', $testTakerIds)
            )
        );
    }
    
    public static function fromFindByTaoDeliveryExecutionIds(array $taoDeliveryExecutionIds): self
    {
        return new self(
            sprintf(
                'Item Attempts with TAO Delivery Execution IDs [%s] do not exist',
                implode(', ', $taoDeliveryExecutionIds)
            )
        );
    }

    public static function fromFindCurrentItemAttemptByOldItemAttempt(ItemAttempt $itemAttempt): self
    {
        return new self(
            sprintf(
                'Current Item Attempts for Item ID %s and TAO Delivery Execution ID %s do not exist',
                $itemAttempt->getItem()->getId()->asString(),
                $itemAttempt->getTaoDeliveryExecutionId()
            )
        );
    }
}
