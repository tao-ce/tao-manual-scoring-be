<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\ItemAttempt;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Factory\ItemAttemptFactory;
use App\Repository\ItemAttemptRepository;
use App\Repository\ItemRepository;
use App\Service\ItemAttempt\ItemAttemptCreator;
use App\Service\ItemAttempt\ItemAttemptUpdater;
use App\Service\Task\TaskStatusUpdater;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class ItemAttemptCreatorTest extends TestCase
{
    private ItemAttemptFactory $itemAttemptFactoryMock;
    private ItemAttemptRepository $itemAttemptRepositoryMock;
    private ItemRepository $itemRepositoryMock;
    private TaskStatusUpdater $taskStatusUpdaterMock;
    private ItemAttemptUpdater $itemAttemptUpdaterMock;
    private LoggerInterface $loggerMock;
    private ItemAttemptCreator $itemAttemptCreator;

    protected function setUp(): void
    {
        $this->itemAttemptFactoryMock = $this->createMock(ItemAttemptFactory::class);
        $this->itemAttemptRepositoryMock = $this->createMock(ItemAttemptRepository::class);
        $this->itemRepositoryMock = $this->createMock(ItemRepository::class);
        $this->taskStatusUpdaterMock = $this->createMock(TaskStatusUpdater::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->itemAttemptUpdaterMock = new ItemAttemptUpdater(
            $this->itemAttemptRepositoryMock,
            $this->taskStatusUpdaterMock,
            $this->loggerMock
        );

        $this->itemAttemptCreator = new ItemAttemptCreator(
            $this->itemAttemptFactoryMock,
            $this->itemAttemptRepositoryMock,
            $this->itemRepositoryMock,
            $this->itemAttemptUpdaterMock
        );
    }

    public function testCreate(): void
    {
        $firstItemMock = $this->createMock(Item::class);
        $firstItemMock->method('getQtiIdentifier')->willReturn('item-one');

        $secondItemMock = $this->createMock(Item::class);
        $secondItemMock->method('getQtiIdentifier')->willReturn('item-second');

        $thirdItemMock = $this->createMock(Item::class);
        $thirdItemMock->method('getQtiIdentifier')->willReturn('item-third');

        $firstItemAttemptMock = $this->createMock(ItemAttempt::class);
        $secondItemAttemptMock = $this->createMock(ItemAttempt::class);

        $this->itemAttemptFactoryMock
            ->expects(self::any())
            ->method('createItemAttempt')
            ->withConsecutive(
                ['TAO-EXECUTION-ID', 1, 'TEST-TAKER-ID', $firstItemMock, 'TEST-TAKER-GROUP-ID'],
                ['TAO-EXECUTION-ID', 1,  'TEST-TAKER-ID', $secondItemMock, 'TEST-TAKER-GROUP-ID'],
            )
            ->willReturnOnConsecutiveCalls(
                $firstItemAttemptMock,
                $secondItemAttemptMock
            );

        $this->itemAttemptRepositoryMock
            ->expects(self::exactly(2))
            ->method('findAllCurrentForPreviousAttempts')
            ->willReturn(new ItemAttemptCollection([]));

        $this->itemAttemptRepositoryMock
            ->expects(self::any(2))
            ->method('persist')
            ->withConsecutive(
                [$firstItemAttemptMock], [$secondItemAttemptMock]
            );

        $this->itemAttemptRepositoryMock
            ->expects(self::any())
            ->method('flush');

        $this->itemRepositoryMock
            ->expects(self::exactly(2))
            ->method('findByTaoDeliveryIdTenantAndLocale')
            ->willReturn(new ItemCollection([$firstItemMock, $secondItemMock]));

        $itemAttemptCollection = $this->itemAttemptCreator->create(
            'TAO-EXECUTION-ID',
            1,
            'TEST-TAKER-ID',
            'TEST-TAKER-GROUP-ID',
            [
                'item-one' => 'RESPONSE_1',
                'item-second' => 'RESPONSE_2',
            ],
            'TAO-DELIVERY-ID',
            'TENANT-ID',
            'locale_1'

        );

        self::assertSame(2, $itemAttemptCollection->count());

        $itemAttemptCollection = $this->itemAttemptCreator->create(
            'TAO-EXECUTION-ID',
            1,
            'TEST-TAKER-ID',
            'TEST-TAKER-GROUP-ID',
            [],
            'TAO-DELIVERY-ID',
            'TENANT-ID',
            'locale_1'
        );

        self::assertSame(0, $itemAttemptCollection->count());
    }
}
