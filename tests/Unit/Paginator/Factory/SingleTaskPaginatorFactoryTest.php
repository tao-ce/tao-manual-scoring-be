<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Paginator\Factory;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\TaskId;
use App\Paginator\Factory\SingleTaskPaginatorFactory;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\TaskRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class SingleTaskPaginatorFactoryTest extends TestCase
{
    private const CURRENT_TASK_ID = 'a1';
    private const PREVIOUS_TASK_ID = 'a2';
    private const NEXT_TASK_ID = 'a3';
    private const NUMBER_OF_TASKS = 5;
    private const NUMBER_OF_SCORED_TASKS = 3;

    private TaskRepository $taskRepositoryMock;
    private SingleTaskPaginatorFactory $subject;
    private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository;

    protected function setUp(): void
    {
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->deliveryExecutionScoringRepository = $this->createMock(DeliveryExecutionScoringRepository::class);

        $this->subject = new SingleTaskPaginatorFactory(
            $this->taskRepositoryMock,
            $this->deliveryExecutionScoringRepository
        );
    }

    public function testCreate(): void
    {
        $currentTaskMock = $this->createTaskMock(self::CURRENT_TASK_ID);
        $currentTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);
        $currentTaskMock->method('isReview')->willReturn(true);

        $previousTaskMock = $this->createTaskMock(self::PREVIOUS_TASK_ID);
        $previousTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);

        $nextTaskMock = $this->createTaskMock(self::NEXT_TASK_ID);
        $nextTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);

        $userMock = $this->createMock(User::class);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn(
                new TaskCollection(
                    [
                        self::PREVIOUS_TASK_ID => $previousTaskMock,
                        self::CURRENT_TASK_ID => $currentTaskMock,
                        self::NEXT_TASK_ID => $nextTaskMock,
                        't1' => $this->createTaskMock('t1'),
                        't2' => $this->createTaskMock('t2'),
                    ]
                )
            );
        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findLinkedTasks')
            ->with($currentTaskMock)
            ->willReturn(
                new TaskCollection(
                    [
                        $this->createTaskMock('t1'),
                        $this->createTaskMock('t2'),
                        $this->createTaskMock('t3'),
                    ]
                )
            );

        $paginator = $this->subject->create($currentTaskMock, $userMock);

        self::assertSame(2, $paginator->getPosition());
        self::assertSame($previousTaskMock, $paginator->getPreviousTask());
        self::assertSame($nextTaskMock, $paginator->getNextTask());
        self::assertSame(self::NUMBER_OF_TASKS, $paginator->getNumberOfTasks());
        self::assertSame(self::NUMBER_OF_SCORED_TASKS, $paginator->getNumberOfScoredTasks());
        self::assertSame(self::CURRENT_TASK_ID, $paginator->getCurrentTask()->getId()->asString());
        self::assertCount(3, $paginator->getLinkedTasks());
    }

    public function testCreateWithLtiUser(): void
    {
        $currentTaskMock = $this->createTaskMock(self::CURRENT_TASK_ID);
        $currentTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);
        $currentTaskMock->method('isReview')->willReturn(true);

        $previousTaskMock = $this->createTaskMock(self::PREVIOUS_TASK_ID);
        $previousTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);

        $nextTaskMock = $this->createTaskMock(self::NEXT_TASK_ID);
        $nextTaskMock->method('getStatus')->willReturn(Task::STATUS_SCORED);

        $userMock = $this->createMock(User::class);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn(
                new TaskCollection(
                    [
                        self::PREVIOUS_TASK_ID => $previousTaskMock,
                        self::CURRENT_TASK_ID => $currentTaskMock,
                        self::NEXT_TASK_ID => $nextTaskMock,
                        't1' => $this->createTaskMock('t1'),
                        't2' => $this->createTaskMock('t2'),
                    ]
                )
            );
        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findLinkedTasks')
            ->with($currentTaskMock)
            ->willReturn(
                new TaskCollection(
                    [
                        $this->createTaskMock('t1'),
                        $this->createTaskMock('t2'),
                        $this->createTaskMock('t3'),
                    ]
                )
            );

        $paginator = $this->subject->create($currentTaskMock, $userMock);

        self::assertSame(2, $paginator->getPosition());
        self::assertSame($previousTaskMock, $paginator->getPreviousTask());
        self::assertSame($nextTaskMock, $paginator->getNextTask());
        self::assertSame(self::NUMBER_OF_TASKS, $paginator->getNumberOfTasks());
        self::assertSame(self::NUMBER_OF_SCORED_TASKS, $paginator->getNumberOfScoredTasks());
        self::assertSame(self::CURRENT_TASK_ID, $paginator->getCurrentTask()->getId()->asString());
        self::assertCount(3, $paginator->getLinkedTasks());
    }

    public function testCreateWithScorersToReview(): void
    {
        $scorersToReview = ['teacher1', 'teacher2'];
        $currentTaskMock = $this->createTaskMock(self::CURRENT_TASK_ID);
        $currentTaskMock->method('isReview')->willReturn(true);
        $userMock = $this->createMock(User::class);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn(new TaskCollection([$currentTaskMock]));

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findLinkedTasks')
            ->with($currentTaskMock, $scorersToReview)
            ->willReturn(new TaskCollection());

        $paginator = $this->subject->create($currentTaskMock, $userMock, $scorersToReview);

        self::assertNotNull($paginator);
    }

    /**
     * @param string $id
     *
     * @return Task|MockObject
     */
    private function createTaskMock(string $id)
    {
        $task = $this->createMock(Task::class);
        $task->method('getId')->willReturn(new TaskId($id));

        return $task;
    }
}
