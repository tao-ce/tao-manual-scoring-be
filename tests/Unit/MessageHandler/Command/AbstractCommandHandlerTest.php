<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Command;

use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Entity\ScoringProject;
use App\Domain\Entity\Tenant;
use App\Domain\Exception\TenantNotFoundException;
use App\Domain\ValueObject\Id\DeliveryId;
use App\Service\Tenant\TenantManager;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

abstract class AbstractCommandHandlerTest extends TestCase
{
    protected const TENANT_ID = 'tenant-1';
    protected const DELIVERY_ID = '123';

    protected Connection $connectionMock;
    protected TenantManager $tenantManagerMock;
    protected LoggerInterface $loggerMock;

    protected function setUp(): void
    {
        $this->connectionMock = $this->createMock(Connection::class);
        $this->tenantManagerMock = $this->createMock(TenantManager::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
    }

    protected function createTenantMock(string $tenantId = self::TENANT_ID): Tenant
    {
        $tenantMock = $this->createMock(Tenant::class);
        $tenantMock->method('getTenantId')->willReturn($tenantId);

        return $tenantMock;
    }

    protected function expectHandlingWillBeTerminated(string $errMsg, bool $withPrefix = true): void
    {
        $this->expectException(UnrecoverableMessageHandlingException::class);

        $expectedErrMsg = $errMsg;
        if ($withPrefix) {
            $expectedErrMsg = sprintf('[T:%s] %s', self::TENANT_ID, $expectedErrMsg);
        }
        $this->expectExceptionMessage($expectedErrMsg);

        $this->loggerMock->expects(self::once())->method('error');
        $this->connectionMock->expects(self::once())->method('rollBack');
    }

    abstract protected function handleMessage(array $arguments = []): void;

    protected function createDeliveryMock(int $numItems, ScoringProject $linkedScoringProject = null): Delivery
    {
        $items = [];
        for ($i = 0; $i < $numItems; $i++) {
            $items[] = $this->createMock(Item::class);
        }

        $delivery = $this->createMock(Delivery::class);
        $delivery->method('getId')->willReturn(new DeliveryId(self::DELIVERY_ID));
        $delivery->method('getItems')->willReturn(new ItemCollection($items));
        $delivery->method('getTenantId')->willReturn(self::TENANT_ID);

        if ($linkedScoringProject) {
            $delivery->method('getScoringProject')->willReturn($linkedScoringProject);
        }

        return $delivery;
    }
}
