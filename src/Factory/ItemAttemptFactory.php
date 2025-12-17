<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;

class ItemAttemptFactory
{
    public function createItemAttempt(
        string $taoDeliveryExecutionId,
        int $attempt,
        string $taoTestTakerId,
        Item $item,
        ?string $taoTestTakerGroupId
    ): ItemAttempt {
        $itemAttempt = new ItemAttempt(
            $taoDeliveryExecutionId,
            $attempt,
            false,
            $taoTestTakerId,
            $item);

        if ($taoTestTakerGroupId) {
            $itemAttempt->setTaoTestTakerGroupId($taoTestTakerGroupId);
        }

        return $itemAttempt;
    }
}
