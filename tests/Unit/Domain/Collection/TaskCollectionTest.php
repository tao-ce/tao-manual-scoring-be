<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Domain\Exception\CollectionException;
use PHPUnit\Framework\TestCase;

final class TaskCollectionTest extends TestCase
{
    public function testConstructor(): void
    {
        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Task" but "stdClass" was given');

        new TaskCollection([$this->createMock(Task::class), new \stdClass()]);
    }

    public function testOffsetSet(): void
    {
        $collection = new TaskCollection([]);
        $collection->offsetSet('foo', $this->createMock(Task::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Task" but "stdClass" was given');

        $collection->offsetSet('bar', new \stdClass());
    }

    public function testSet(): void
    {
        $collection = new TaskCollection([]);
        $collection->set('foo', $this->createMock(Task::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Task" but "stdClass" was given');

        $collection->set('bar', new \stdClass());
    }

    public function testAdd(): void
    {
        $collection = new TaskCollection([]);
        $collection->add($this->createMock(Task::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Task" but "stdClass" was given');

        $collection->add(new \stdClass());
    }

    public function testGetScored(): void
    {
        $task1 = $this->createMock(Task::class);
        $task1
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_UNSCORED);
        $task2 = $this->createMock(Task::class);
        $task2
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_SCORED);
        $task3 = $this->createMock(Task::class);
        $task3
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_SCORED);

        $this->assertCount(
            2,
            (new TaskCollection([$task1, $task2, $task3]))->getScored()
        );
    }

    public function testGetUnscored(): void
    {
        $task1 = $this->createMock(Task::class);
        $task1
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_UNSCORED);
        $task2 = $this->createMock(Task::class);
        $task2
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_UNSCORED);
        $task3 = $this->createMock(Task::class);
        $task3
            ->expects(self::once())
            ->method('getStatus')
            ->willReturn(Task::STATUS_SCORED);

        $this->assertCount(
            2,
            (new TaskCollection([$task1, $task2, $task3]))->getUnscored()
        );
    }

    public function testGetIsBookmarked(): void
    {
        $task1 = $this->createMock(Task::class);
        $task1
            ->expects(self::once())
            ->method('isBookmarked')
            ->willReturn(true);
        $task2 = $this->createMock(Task::class);
        $task2
            ->expects(self::once())
            ->method('isBookmarked')
            ->willReturn(false);
        $task3 = $this->createMock(Task::class);
        $task3
            ->expects(self::once())
            ->method('isBookmarked')
            ->willReturn(true);

        $this->assertCount(
            2,
            (new TaskCollection([$task1, $task2, $task3]))->getIsBookmarked()
        );
    }

    public function testHasIsBookmarkedReturnFalse(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('isBookmarked')->willReturn(false);

        self::assertFalse((new TaskCollection([$task]))->hasIsBookmarked());
    }

    public function testHasIsBookmarkedReturnTrue(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('isBookmarked')->willReturn(true);

        self::assertTrue((new TaskCollection([$task]))->hasIsBookmarked());
    }

    public function testHasUnscoredReturnFalse(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('getStatus')->willReturn('scored');

        self::assertFalse((new TaskCollection([$task]))->hasUnscored());
    }

    public function testHasUnscoredReturnTrue(): void
    {
        $task = $this->createMock(Task::class);
        $task->method('getStatus')->willReturn('unscored');

        self::assertTrue((new TaskCollection([$task]))->hasUnscored());
    }
}
