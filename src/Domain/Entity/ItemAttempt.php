<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Id\ItemAttemptId;

class ItemAttempt extends AbstractAttempt
{

    //TODO: potentially obsolete
    private ?string $taoTestTakerGroupId = null;

    public function __construct(
        string $taoDeliveryExecutionId,
        int    $attempt,
        bool   $current,
        string $taoTestTakerId,
        private readonly Item $item
    ) {
        parent::__construct($taoDeliveryExecutionId, $attempt, $current, $taoTestTakerId);
    }

    public function getId(): ItemAttemptId
    {
        return $this->sanitizeId(ItemAttemptId::class);
    }

    public function getTaoTestTakerGroupId(): ?string
    {
        return $this->taoTestTakerGroupId;
    }

    public function setTaoTestTakerGroupId(?string $taoTestTakerGroupIds = null): self
    {
        $this->taoTestTakerGroupId = $taoTestTakerGroupIds;

        return $this;
    }

    public function getItem(): Item
    {
        return $this->item;
    }
}
