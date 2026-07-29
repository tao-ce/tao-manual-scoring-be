<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringGetter;
use App\Service\Task\TaskCollectionGetter;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TaskCollectionGetterTest extends TestCase
{
    private LoggerInterface $loggerMock;
    private DeliveryExecutionScoringGetter $deliveryExecutionScoringGetter;
    private TaskCollectionGetter $taskCollectionGetter;

    protected function setUp(): void
    {
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->deliveryExecutionScoringGetter = $this->createMock(DeliveryExecutionScoringGetter::class);

        $this->taskCollectionGetter = new TaskCollectionGetter($this->deliveryExecutionScoringGetter);
    }

    public function testGetSubmittableTasksReturnNoTask(): void
    {
        $taskIdMock = $this->createMock(TaskId::class);
        $taskIdMock->method('asString')->willReturn('TASK-ID');

        $itemMock = $this->createMock(Item::class);
        $itemMock->method('getCategory')->willReturn('category');

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getItem')->willReturn($itemMock);

        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getId')->willReturn($taskIdMock);
        $taskMock->method('getItemAttempt')->willReturn($itemAttemptMock);

        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('getValues')->willReturn([$taskMock]);

         $this->loggerMock
            ->expects(self::any())
            ->method('debug')
            ->with('Task with ID `TASK-ID` will not be submitted in fact, due to scoring strategy decision', []);

        $taskCollection = $this->taskCollectionGetter->getSubmittableTasks($taskCollectionMock);

        self::assertTrue($taskCollection->isEmpty());
    }

    public function testGetSubmittableTasks(): void
    {
        $firstItemAttemptMock = $this->createMock(ItemAttempt::class);
        $secondItemAttemptMock = $this->createMock(ItemAttempt::class);

        $firstTaskMock = $this->createMock(Task::class);
        $firstTaskMock->method('getItemAttempt')->willReturn($firstItemAttemptMock);

        $secondTaskMock = $this->createMock(Task::class);
        $secondTaskMock->method('getItemAttempt')->willReturn($secondItemAttemptMock);

        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('getValues')->willReturn([$firstTaskMock, $secondTaskMock]);

        $taskCollection = $this->taskCollectionGetter->getSubmittableTasks($taskCollectionMock);

        self::assertCount(0, $taskCollection);
    }
}
