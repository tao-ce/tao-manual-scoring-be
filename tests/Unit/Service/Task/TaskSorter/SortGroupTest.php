<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task\TaskSorter;

use App\Domain\Entity\SessionToken;
use App\Service\Task\TaskSorter\SortBy\SortByDeliveryId;
use App\Service\Task\TaskSorter\SortBy\SortByItemOrderNumber;
use App\Service\Task\TaskSorter\SortBy\SortByItemTitle;
use App\Service\Task\TaskSorter\SortBy\UnScoredFirst;
use App\Service\Task\TaskSorter\SortGroup;
use PHPUnit\Framework\TestCase;

class SortGroupTest extends TestCase
{
    private SessionToken $sessionTokenMock;
    private SortGroup $sortGroup;

    protected function setUp(): void
    {
        $this->sessionTokenMock = $this->createMock(SessionToken::class);
        $this->sortGroup = new SortGroup();
    }

    /**
     * @dataProvider sortGroupDataProvider
     */
    public function testGetSortGroup(array $expectedResult, array $sessionTokenCalls): void
    {
        $this
            ->sessionTokenMock
            ->expects($this->exactly(count($sessionTokenCalls)))
            ->method('getDatum')
            ->willReturnOnConsecutiveCalls(...$sessionTokenCalls);

        self::assertSame($expectedResult, $this->sortGroup->getSortGroup($this->sessionTokenMock));
    }
    
    public function sortGroupDataProvider(): array
    {
        return [
            'default' => [
                'expectedResult' => [SortByDeliveryId::class, SortByItemOrderNumber::class],
                'sessionTokenCalls' => [null, null]
            ],
            'delivery' => [
                'expectedResult' => [SortByDeliveryId::class, SortByItemOrderNumber::class],
                'sessionTokenCalls' => [null, 'delivery']
            ],
            'item' => [
                'expectedResult' => [SortByItemOrderNumber::class, SortByDeliveryId::class],
                'sessionTokenCalls' => [null, 'item']
            ],
            'title' => [
                'expectedResult' => [SortByItemTitle::class, SortByDeliveryId::class],
                'sessionTokenCalls' => [null, 'title']
            ],
            'unscored default' => [
                'expectedResult' => [UnScoredFirst::class, SortByDeliveryId::class, SortByItemOrderNumber::class],
                'sessionTokenCalls' => ['true', null]
            ],
            'unscored, delivery' => [
                'expectedResult' => [UnScoredFirst::class, SortByDeliveryId::class, SortByItemOrderNumber::class],
                'sessionTokenCalls' => ['true', 'delivery']
            ],
            'unscored, item' => [
                'expectedResult' => [UnScoredFirst::class, SortByItemOrderNumber::class, SortByDeliveryId::class],
                'sessionTokenCalls' => ['true', 'item']
            ],
            'unscored, title' => [
                'expectedResult' => [UnScoredFirst::class, SortByItemTitle::class, SortByDeliveryId::class],
                'sessionTokenCalls' => ['true', 'title']
            ],
        ];
    }
}

