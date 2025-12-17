<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use PHPUnit\Framework\TestCase;

class DeliveryExecutionScoringNotFoundExceptionTest extends TestCase
{
    public function testFromFindByTaoDeliveryExecutionIdAndUserId(): void
    {
        $this->expectException(DeliveryExecutionScoringNotFoundException::class);
        $this->expectExceptionMessage('DeliveryExecutionScoring with taoDeliveryExecutionId `foo` and userId `bar` does not exist');

        throw DeliveryExecutionScoringNotFoundException::fromFindByTaoDeliveryExecutionIdAndUserId('foo', 'bar');
    }
}
