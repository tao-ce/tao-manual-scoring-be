<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\Delivery;
use Carbon\Carbon;

class DeliveryFactory
{
    public function create(
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        int    $receivedAt,
        string $tenantId
    ): Delivery {
        return new Delivery(
            $taoDeliveryId,
            $testTitle,
            $testQtiIdentifier,
            Carbon::createFromTimestamp($receivedAt),
            $tenantId
        );
    }
}
