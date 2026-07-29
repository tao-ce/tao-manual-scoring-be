<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Paginator\Factory;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\Paginator\Factory\TasksPaginatorFactory;
use App\Paginator\TasksPaginator;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TasksPaginatorFactoryTest extends TestCase
{
    private const TASK_1_ID = '1';
    private const TASK_2_ID = '2';
    private const TASK_3_ID = '3';
    private const NUMBER_OF_TASKS = 3;
    private const IS_APPEAL = true;

    /** @var TaskRepository|MockObject */
    private $taskRepositoryMock;

    /** @var TasksPaginator */
    private $subject;

    protected function setUp(): void
    {
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->subject = new TasksPaginatorFactory($this->taskRepositoryMock);
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function testCreate(): void
    {
        $reviewTask1Mock = $this->createReviewTaskMock(self::TASK_1_ID);
        $reviewTask2Mock = $this->createReviewTaskMock(self::TASK_2_ID);
        $reviewTask3Mock = $this->createReviewTaskMock(self::TASK_3_ID);

        $criteriaMock = $this->createMock(TaskListQueryCriteria::class);
        $criteriaMock->method('isScopeTest')->willReturn(false);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findByCriteria')
            ->willReturn(new TaskCollection([
                self::TASK_1_ID => $reviewTask1Mock,
                self::TASK_2_ID => $reviewTask2Mock,
                self::TASK_3_ID => $reviewTask3Mock,
            ]));

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('countByCriteria')
            ->willReturn(self::NUMBER_OF_TASKS);

        $this->taskRepositoryMock
            ->method('findLinkedTasks')
            ->with($reviewTask1Mock)
            ->willReturn(new TaskCollection([
                $this->createScoringTaskMock(self::TASK_1_ID),
            ]));

        $this->taskRepositoryMock
            ->method('findLinkedTasks')
            ->with($reviewTask2Mock)
            ->willReturn(new TaskCollection([
                $this->createScoringTaskMock(self::TASK_2_ID),
            ]));

        $this->taskRepositoryMock
            ->method('findLinkedTasks')
            ->with($reviewTask3Mock)
            ->willReturn(new TaskCollection([
                $this->createScoringTaskMock(self::TASK_3_ID),
            ]));

        $paginator = $this->subject->create($criteriaMock, self::IS_APPEAL);

        self::assertSame($criteriaMock, $paginator->getCriteria());
        self::assertSame(self::NUMBER_OF_TASKS, $paginator->getNumTotal());
        self::assertSame([1, 2, 3], $paginator->getTasks()->getKeys());
        self::assertCount(3, ($linkedTasks = $paginator->getLinkedTasks()));

        foreach ([1, 2, 3] as $taskId) {
            self::assertCount(1, $linkedTasks[$taskId]);
        }
    }

    private function createScoringTaskMock(string $id): Task
    {
        $itemAttemptMock = $this->createMock(ItemAttempt::class);

        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getId')->willReturn(new TaskId($id));
        $taskMock->method('isScoring')->willReturn(true);
        $taskMock->method('getTestAttempt')->willReturn(null);
        $taskMock->method('getItemAttempt')->willReturn($itemAttemptMock);

        return $taskMock;
    }

    private function createReviewTaskMock(string $id): Task
    {
        $itemAttemptMock = $this->createMock(ItemAttempt::class);

        $taskMock = $this->createMock(Task::class);
        $taskMock->method('getId')->willReturn(new TaskId($id));
        $taskMock->method('isReview')->willReturn(true);
        $taskMock->method('getTestAttempt')->willReturn(null);
        $taskMock->method('getItemAttempt')->willReturn($itemAttemptMock);


        return $taskMock;
    }
}
