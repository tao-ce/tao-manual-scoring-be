<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Message\Command;

use App\Domain\Message\Command\CreateResponsesCommand;
use PHPUnit\Framework\TestCase;

class CreateResponsesCommandTest extends TestCase
{
    public function testGetters(): void
    {
        $message = new CreateResponsesCommand(
            ($tenantId = 'tenantId'),
            ($deliveryId = 'foo'),
            ($deliveryExecutionId = 'bar'),
            ($testTakerId = 'baz'),
            ($testTakerGroupId = 'qux'),
            []
        );

        $this->assertSame($tenantId, $message->getTenantId());
        $this->assertSame($deliveryId, $message->getTaoDeliveryId());
        $this->assertSame($deliveryExecutionId, $message->getTaoDeliveryExecutionId());
        $this->assertSame($testTakerId, $message->getTestTakerId());
        $this->assertSame($testTakerGroupId, $message->getTestTakerGroupId());
        $this->assertSame([], $message->getResponses());
    }
}
