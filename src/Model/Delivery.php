<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model;

use DateTime;
final readonly class Delivery
{
    public function __construct(
        private string $taoDeliveryId,
        private string $testTitle,
        private string $testQtiIdentifier,
        private DateTime $receivedAt,
        private string $tenantId
    ) { }

    public function getTaoDeliveryId(): string
    {
        return $this->taoDeliveryId;
    }

    public function getTestTitle(): string
    {
        return $this->testTitle;
    }

    public function getTestQtiIdentifier(): string
    {
        return $this->testQtiIdentifier;
    }

    public function getReceivedAt(): DateTime
    {
        return $this->receivedAt;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }
}
