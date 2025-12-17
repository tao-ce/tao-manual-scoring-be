<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecutionScoring\Exception;

use Exception;

class DeliveryExecutionScoringAlreadyExistsException extends Exception
{
    public static function fromAlreadyExists(string $taoDeliveryExecutionId, string $userId): self
    {
        return new self(
            sprintf(
                'Delivery execution scoring for delivery execution %s and user %s already exists',
                $taoDeliveryExecutionId,
                $userId
            )
        );
    }
}
