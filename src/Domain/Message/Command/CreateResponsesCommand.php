<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Message\Command;

use App\Domain\Message\AbstractTenantAwareMessage;

final class CreateResponsesCommand extends AbstractTenantAwareMessage
{
    private string $taoDeliveryId;
    private string $taoDeliveryExecutionId;
    private string $testTakerId;
    private ?string $testTakerGroupId;
    private array $responses;

    public function __construct(
        string $tenantId,
        string $taoDeliveryId,
        string $taoDeliveryExecutionId,
        string $testTakerId,
        ?string $testTakerGroupId = null,
        array $responses = []
    ) {
        parent::__construct($tenantId);

        $this->taoDeliveryId = $taoDeliveryId;
        $this->taoDeliveryExecutionId = $taoDeliveryExecutionId;
        $this->testTakerId = $testTakerId;
        $this->testTakerGroupId = $testTakerGroupId;
        $this->responses = $responses;
    }

    public function getTaoDeliveryId(): string
    {
        return $this->taoDeliveryId;
    }

    public function getTaoDeliveryExecutionId(): string
    {
        return $this->taoDeliveryExecutionId;
    }

    public function getTestTakerId(): string
    {
        return $this->testTakerId;
    }

    public function getTestTakerGroupId(): ?string
    {
        return $this->testTakerGroupId;
    }

    public function getResponses(): array
    {
        return $this->responses;
    }
}
