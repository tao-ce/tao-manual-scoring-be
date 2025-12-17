<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\ItemAttemptNotFoundException;
use PHPUnit\Framework\TestCase;

class ItemAttemptNotFoundExceptionTest extends TestCase
{
    public function testFromFindByTaoDeliveryExecutionId(): void
    {
        $this->expectException(ItemAttemptNotFoundException::class);
        $this->expectExceptionMessage('Item Attempts with TAO Delivery Execution ID "foo" attempt number 1 do not exist');

        throw ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionId('foo', 1);
    }
}
