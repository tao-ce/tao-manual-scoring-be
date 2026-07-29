<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class TestAttemptNotFoundException extends DomainException
{
    public static function fromFindByTaoDeliveryExecutionId(string $taoDeliveryExecutionId, int $attempt): self
    {
        return new self(
            sprintf(
                'Test Attempt with TAO Delivery Execution ID "%s" attempt number %s do not exist',
                $taoDeliveryExecutionId,
                $attempt
            )
        );
    }

    public static function fromFindByTaoDeliveryIdsAndTaoTestTakerIds(array $deliveryIds, array $testTakerIds): self
    {
        return new self(
            sprintf(
                'Test Attempts with TAO Delivery IDs [%s] and TAO Test Taker IDs [%s] do not exist',
                implode(', ', $deliveryIds),
                implode(', ', $testTakerIds)
            )
        );
    }

    public static function fromFindByTaoDeliveryExecutionIds(array $taoDeliveryExecutionIds): self
    {
        return new self(
            sprintf(
                'Test Attempts with TAO Delivery Execution IDs [%s] do not exist',
                implode(', ', $taoDeliveryExecutionIds)
            )
        );
    }
}
