<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Exception\TaskSorterException;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Repository\TestAttemptRepository;
use App\Service\Task\TaskSorter;
use App\Service\Task\TaskSorter\SortBy\SortByDeliveryId;
use App\Service\Task\TaskSorter\SortBy\SortByItemOrderNumber;
use App\Service\Task\TaskSorter\SortBy\SortByItemTitle;
use App\Service\Task\TaskSorter\SortBy\UnScoredFirst;
use DateTime;
use PHPUnit\Framework\TestCase;

final class TaskSorterTest extends TestCase
{
    private TaskSorter $taskSorter;

    protected function setUp(): void
    {
        $this->taskSorter = new TaskSorter(
            new TaskSorter\SortGroup(),
            new TaskSorter\GetDeliveryId(
                $this->createMock(ItemAttemptRepository::class),
                $this->createMock(TestAttemptRepository::class)
            )
        );
    }

    public function testSortCollectionThrowExceptionWithoutDeliveryIds(): void
    {
        $this->expectException(TaskSorterException::class);
        $this->expectExceptionMessage('Unable to sort tasks without delivery ids');

        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $sessionTokenMock = $this->createMock(SessionToken::class);

        $this->taskSorter->sortCollection($taskCollectionMock, $sessionTokenMock);
    }

    public function testSortCollectionByDefaultValue(): void
    {
        $sessionTokenMock = $this->createMock(SessionToken::class);

        $sessionTokenMock
            ->expects(self::exactly(4))
            ->method('getDatum')
            ->willReturnOnConsecutiveCalls(null, null, null, ['delivery-two', 'delivery-one']);

        $firstItemMock = $this->createMock(Item::class);
        $firstItemMock->method('getOrderNumber')->willReturn(1);

        $secondItemMock = $this->createMock(Item::class);
        $secondItemMock->method('getOrderNumber')->willReturn(3);

        $thirdItemMock = $this->createMock(Item::class);
        $thirdItemMock->method('getOrderNumber')->willReturn(0);

        $fourthItemMock = $this->createMock(Item::class);
        $fourthItemMock->method('getOrderNumber')->willReturn(1);

        $firstTaskMock = $this->createMock(Task::class);
        $firstTaskMock->method('getItem')->willReturn($firstItemMock);

        $secondTaskMock = $this->createMock(Task::class);
        $secondTaskMock->method('getItem')->willReturn($secondItemMock);

        $thirdTaskMock = $this->createMock(Task::class);
        $thirdTaskMock->method('getItem')->willReturn($thirdItemMock);

        $fourthTaskMock = $this->createMock(Task::class);
        $fourthTaskMock->method('getItem')->willReturn($fourthItemMock);

        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock
            ->expects(self::once())
            ->method('getValues')
            ->willReturn([$firstTaskMock, $secondTaskMock, $thirdTaskMock, $fourthTaskMock]);

        $taskCollectionSorted = $this->taskSorter->sortCollection($taskCollectionMock, $sessionTokenMock);

        $tasks = $taskCollectionSorted->getValues();

        self::assertEquals($fourthTaskMock, $tasks[0]);
        self::assertEquals($secondTaskMock, $tasks[1]);
        self::assertEquals($thirdTaskMock, $tasks[2]);
        self::assertEquals($firstTaskMock, $tasks[3]);
    }

    public function testSortCollectionByItem(): void
    {
        $sessionTokenMock = $this->createMock(SessionToken::class);
        $sessionTokenMock
            ->expects(self::exactly(4))
            ->method('getDatum')
            ->willReturnOnConsecutiveCalls(null, 'item', null, ['delivery-two', 'delivery-one']);

        $firstItemMock = $this->createMock(Item::class);
        $firstItemMock->method('getOrderNumber')->willReturn(1);

        $secondItemMock = $this->createMock(Item::class);
        $secondItemMock->method('getOrderNumber')->willReturn(1);

        $thirdItemMock = $this->createMock(Item::class);
        $thirdItemMock->method('getOrderNumber')->willReturn(0);

        $fourthItemMock = $this->createMock(Item::class);
        $fourthItemMock->method('getOrderNumber')->willReturn(0);

        $firstTaskMock = $this->createMock(Task::class);
        $firstTaskMock->method('getItem')->willReturn($firstItemMock);

        $secondTaskMock = $this->createMock(Task::class);
        $secondTaskMock->method('getItem')->willReturn($secondItemMock);

        $thirdTaskMock = $this->createMock(Task::class);
        $thirdTaskMock->method('getItem')->willReturn($thirdItemMock);

        $fourthTaskMock = $this->createMock(Task::class);
        $fourthTaskMock->method('getItem')->willReturn($fourthItemMock);

        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock
            ->expects(self::once())
            ->method('getValues')
            ->willReturn([$firstTaskMock, $secondTaskMock, $thirdTaskMock, $fourthTaskMock]);

        $taskCollectionSorted = $this->taskSorter->sortCollection($taskCollectionMock, $sessionTokenMock);

        $tasks = $taskCollectionSorted->getValues();

        self::assertEquals($fourthTaskMock, $tasks[0]);
        self::assertEquals($thirdTaskMock, $tasks[1]);
        self::assertEquals($secondTaskMock, $tasks[2]);
        self::assertEquals($firstTaskMock, $tasks[3]);
    }

    /**
     * @dataProvider sortCollectionDataProvider
     */
    public function testSortCollection(array $tasks, array $deliveryIds, array $sortGroup, array $expectedOrder): void
    {
        $getDeliveryIdMock = $this->createMock(TaskSorter\GetDeliveryId::class);
        $sortGroupMock = $this->createMock(TaskSorter\SortGroup::class);
        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $sessionTokenMock = $this->createMock(SessionToken::class);

        $taskSorter = new TaskSorter($sortGroupMock, $getDeliveryIdMock);

        $sortGroupMock->expects($this->once())->method('getSortGroup')->willReturn($sortGroup);
        $getDeliveryIdMock->expects($this->once())->method('getDeliverIdsFlipped')->willReturn($deliveryIds);
        $taskCollectionMock->expects($this->once())->method('getValues')->willReturn($tasks);

        $actualCollection = $taskSorter->sortCollection($taskCollectionMock, $sessionTokenMock);
        $actualValues = $actualCollection->getValues();

        foreach ($expectedOrder as $i => $value)
        {
            self::assertSame(
                $tasks[$value]->getItem()->getTitle(),
                $actualValues[$i]->getItem()->getTitle()
            );
        }
    }

    public function sortCollectionDataProvider(): array
    {
        $data = [
            0 => [
                'tao_delivery_id' => '9',
                'title' => 'X',
                'order_number' => 1,
                'delivery_order_number' => 7,
                'status' => Task::STATUS_UNSCORED
            ],
            1 => [
                'tao_delivery_id' => '7',
                'title' => 'AJ',
                'order_number' => 9,
                'delivery_order_number' => 3,
                'status' => Task::STATUS_UNSCORED
            ],
            2 => [
                'tao_delivery_id' => '8',
                'title' => 's',
                'order_number' => 7,
                'delivery_order_number' => 6,
                'status' => Task::STATUS_SCORED
            ],
            3 => [
                'tao_delivery_id' => '5',
                'title' => 'Z',
                'order_number' => 2,
                'delivery_order_number' => 4,
                'status' => Task::STATUS_SCORED
            ],
            4 => [
                'tao_delivery_id' => '4',
                'tao_delivery_execution_id' => '34t43c',
                'title' => 'AI',
                'order_number' => 4,
                'delivery_order_number' => 0,
                'status' => Task::STATUS_UNSCORED
            ],
            5 => [
                'tao_delivery_id' => '6',
                'tao_delivery_execution_id' => '4c3x43x',
                'title' => '2',
                'order_number' => 5,
                'delivery_order_number' => 5,
                'status' => Task::STATUS_UNSCORED
            ],
            6 => [
                'tao_delivery_id' => '2',
                'tao_delivery_execution_id' => '5435c35',
                'title' => '9',
                'order_number' => 6,
                'delivery_order_number' => 2,
                'status' => Task::STATUS_SCORED
            ],
            7 => [
                'tao_delivery_id' => '1',
                'tao_delivery_execution_id' => '4x24t',
                'title' => 'B',
                'order_number' => 3,
                'delivery_order_number' => 1,
                'status' => Task::STATUS_UNSCORED
            ],
        ];

        $tasks = [];
        $deliveryIds = [];
        foreach ($data as $id => $task) {

            $item = new Item(
                'qti_identifier',
                $task['title'],
                $task['tao_delivery_id'],
                'test_title',
                'test_qti_identifier',
                new DateTime('now'),
                'tenant-1',
                'locale_1',
                $task['order_number']
            );

            $itemAttempt = new ItemAttempt(
                'tao_delivery_execution_id',
                1,
                true,
                'tao_test_taker_id',
                $item
            );

            $taskObject = new Task(
                TaskType::scoring(),
                'user-1',
                'session-1'
            );

            $taskObject->setItemAttempt($itemAttempt);

            $tasks[$id] = $taskObject;
            $tasks[$id]->setStatus($task['status']);

            $deliveryIds[$task['tao_delivery_id']] = $task['delivery_order_number'];
        }

        return [
            'sort by default' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [SortByDeliveryId::class],
                'expectedOrder' => [4, 7, 6, 1, 3, 5, 2, 0],
            ],
            'sort by title' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [SortByItemTitle::class, SortByDeliveryId::class],
                'expectedOrder' => [5, 6, 4, 1, 7, 0, 3, 2],
            ],
            'sort by item' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [SortByItemOrderNumber::class, SortByDeliveryId::class],
                'expectedOrder' => [0, 3, 7, 4, 5, 6, 2, 1],
            ],
            'sort by unscored first default' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [UnScoredFirst::class, SortByDeliveryId::class],
                'expectedOrder' => [4, 7, 1, 5, 0, 6, 3, 2],
            ],
            'sort by unscored first title' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [UnScoredFirst::class, SortByItemTitle::class, SortByDeliveryId::class],
                'expectedOrder' => [5, 4, 1, 7, 0, 6, 3, 2],
            ],
            'sort by unscored first item' => [
                $tasks,
                $deliveryIds,
                'sortGroup' => [UnScoredFirst::class, SortByItemOrderNumber::class, SortByDeliveryId::class],
                'expectedOrder' => [0, 7, 4, 5, 1, 3, 6, 2],
            ],
        ];
    }
}
