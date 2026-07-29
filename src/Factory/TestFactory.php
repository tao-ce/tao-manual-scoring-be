<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\Delivery;
use App\Domain\Entity\Test;

class TestFactory
{
    public function create(
        Delivery $delivery,
        ?string $locale = null,
    ): Test {

        return new Test(
            $delivery->getTaoDeliveryId(),
            $delivery->getTestTitle(),
            $delivery->getTestQtiIdentifier(),
            $delivery->getReceivedAt(),
            $delivery->getTenantId(),
            $locale,
        );
    }
}
