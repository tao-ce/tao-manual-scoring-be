<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class DeliveryExecutionScoringNotFoundException extends DomainException
{
    public static function fromFindByTaoDeliveryExecutionIdAndUserId(string $taoDeliveryExecutionId, string $userId): self
    {
        return new self(
            sprintf(
                'DeliveryExecutionScoring with taoDeliveryExecutionId `%s` and userId `%s` does not exist',
                $taoDeliveryExecutionId,
                $userId
            )
        );
    }
}
