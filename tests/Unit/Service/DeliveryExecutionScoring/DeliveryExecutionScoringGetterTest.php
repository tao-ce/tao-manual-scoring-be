<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\DeliveryExecutionScoring;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringCache;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringGetter;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class DeliveryExecutionScoringGetterTest extends TestCase
{
    public function testGetDeliveryExecutionScoringForDeliveryExecutionIdUsesCache(): void
    {
        $repository = $this->createMock(DeliveryExecutionScoringRepository::class);
        $cache = new DeliveryExecutionScoringCache();
        $logger = $this->createMock(LoggerInterface::class);

        $cached = new DeliveryExecutionScoring('user-1', 'delivery-1', null, false, null, false, null, false);
        $cache->set('delivery-1|user-1|0', $cached);

        $repository->expects(self::never())
            ->method('findByTaoDeliveryExecutionIdAndUserId');

        $subject = new DeliveryExecutionScoringGetter($repository, $cache, $logger);

        $result = $subject->getDeliveryExecutionScoringForDeliveryExecutionId('delivery-1', 'user-1', false);

        self::assertSame($cached, $result);
    }

    public function testBatchSeedsCacheForSingleLookup(): void
    {
        $repository = $this->createMock(DeliveryExecutionScoringRepository::class);
        $cache = new DeliveryExecutionScoringCache();
        $logger = $this->createMock(LoggerInterface::class);

        $scoring = new DeliveryExecutionScoring('user-1', 'delivery-1', null, false, null, false, null, false);

        $repository->expects(self::once())
            ->method('findByTaoDeliveryExecutionIdsAndUserId')
            ->with(['delivery-1'], 'user-1', false)
            ->willReturn([$scoring]);

        $repository->expects(self::never())
            ->method('findByTaoDeliveryExecutionIdAndUserId');

        $subject = new DeliveryExecutionScoringGetter($repository, $cache, $logger);

        $subject->getDeliveryExecutionScoringBatch(['delivery-1'], 'user-1', false);

        $result = $subject->getDeliveryExecutionScoringForDeliveryExecutionId('delivery-1', 'user-1', false);

        self::assertSame($scoring, $result);
    }
}
