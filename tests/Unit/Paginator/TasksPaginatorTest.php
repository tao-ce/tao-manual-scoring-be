<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Paginator;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Paginator\TasksPaginator;
use App\Repository\Query\TaskListQueryCriteria;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TasksPaginatorTest extends TestCase
{
    private const NUMBER_OF_TASKS = 10;

    /** @var TaskListQueryCriteria|MockObject */
    private $criteriaMock;

    /** @var TasksPaginator */
    private $subject;

    protected function setUp(): void
    {
        $this->criteriaMock = $this->createMock(TaskListQueryCriteria::class);
        $this->subject = new TasksPaginator(
            $this->criteriaMock,
            self::NUMBER_OF_TASKS,
            new TaskCollection([
                1 => $this->createMock(Task::class),
                2 => $this->createMock(Task::class),
                3 => $this->createMock(Task::class),
            ]),
            [
                1 => new TaskCollection([
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                ]),
                2 => new TaskCollection([
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                ]),
                3 => new TaskCollection([
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                    $this->createMock(Task::class),
                ]),
            ]
        );
    }

    public function testGetCriteria(): void
    {
        self::assertSame($this->criteriaMock, $this->subject->getCriteria());
    }

    public function testGetNumTotal(): void
    {
        self::assertSame(self::NUMBER_OF_TASKS, $this->subject->getNumTotal());
    }

    public function testGetTasks(): void
    {
        self::assertSame([1, 2, 3], $this->subject->getTasks()->getKeys());
    }

    public function testGetLinkedTasks(): void
    {
        self::assertCount(3, ($linkedTasks = $this->subject->getLinkedTasks()));

        foreach ([1, 2, 3] as $taskId) {
            self::assertCount(3, $linkedTasks[$taskId]);
        }
    }
}
