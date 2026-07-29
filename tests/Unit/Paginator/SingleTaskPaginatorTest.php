<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Paginator;

use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\Paginator\SingleTaskPaginator;
use PHPUnit\Framework\TestCase;

class SingleTaskPaginatorTest extends TestCase
{
    private const CURRENT_TASK_ID = '1';
    private const POSITION = 1;
    private const NUMBER_OF_TASKS = 10;
    private const NUMBER_OF_SCORED_TASKS = 5;

    private SingleTaskPaginator $subject;
    private Task $taskMock;
    private Task $previousTask;
    private Task $nextTask;

    protected function setUp(): void
    {
        $this->taskMock = $this->createMock(Task::class);
        $this->taskMock->method('getId')->willReturn(new TaskId(self::CURRENT_TASK_ID));

        $this->previousTask = $this->createMock(Task::class);
        $this->nextTask = $this->createMock(Task::class);

        $this->subject = new SingleTaskPaginator(
            $this->taskMock,
            new TaskCollection([
                $this->createMock(Task::class),
                $this->createMock(Task::class),
                $this->createMock(Task::class),
            ]),
            self::POSITION,
            $this->previousTask,
            $this->nextTask,
            self::NUMBER_OF_TASKS,
            self::NUMBER_OF_SCORED_TASKS,
            0,
            new ItemCollection([
                $this->createMock(Item::class),
                $this->createMock(Item::class),
                $this->createMock(Item::class),
            ]),
            new TestCollection([]),
            null,
            null
        );
    }

    public function testGetPosition(): void
    {
        self::assertSame(self::POSITION, $this->subject->getPosition());
    }

    public function testGetPreviousTask(): void
    {
        self::assertSame($this->previousTask, $this->subject->getPreviousTask());
    }

    public function testGetNextTask(): void
    {
        self::assertSame($this->nextTask, $this->subject->getNextTask());
    }

    public function testGetNumberOfTasks(): void
    {
        self::assertSame(self::NUMBER_OF_TASKS, $this->subject->getNumberOfTasks());
    }

    public function testGetNumberOfScoredTasks(): void
    {
        self::assertSame(self::NUMBER_OF_SCORED_TASKS, $this->subject->getNumberOfScoredTasks());
    }

    public function testGetCurrentTask(): void
    {
        self::assertSame(self::CURRENT_TASK_ID, $this->subject->getCurrentTask()->getId()->asString());
    }

    public function testGetLinkedTasks(): void
    {
        self::assertCount(3, $this->subject->getLinkedTasks());
    }

    public function testGetLinkedTasksDeliveryExecutionScoring(): void
    {
        $linkedTasksDeliveryExecutionScoring = [
            new DeliveryExecutionScoring('userId', 'taoDeliveryExecutionId', 'note', true, 'suspicious note', false),
        ];

        $this->subject = new SingleTaskPaginator(
            $this->taskMock,
            new TaskCollection([
                $this->createMock(Task::class),
                $this->createMock(Task::class),
                $this->createMock(Task::class),
            ]),
            self::POSITION,
            $this->previousTask,
            $this->nextTask,
            self::NUMBER_OF_TASKS,
            self::NUMBER_OF_SCORED_TASKS,
            0,
            new ItemCollection([
                $this->createMock(Item::class),
                $this->createMock(Item::class),
                $this->createMock(Item::class),
            ]),
            new TestCollection([]),
            null,
            $linkedTasksDeliveryExecutionScoring
        );

        $this->assertSame($linkedTasksDeliveryExecutionScoring, $this->subject->getLinkedTasksDeliveryExecutionScoring());
    }
}
