<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Service\Log\ActivityLoggerService;
use App\Service\Task\TaskStatusUpdater;
use DateTimeInterface;
use Monolog\Logger;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TaskStatusUpdaterTest extends TestCase
{
    private TaskRepository&MockObject $taskRepository;
    private ActivityLoggerService&MockObject $activityLoggerService;
    private SessionTokenRepository&MockObject $sessionTokenRepository;
    private LoggerInterface $logger;
    private TaskStatusUpdater $subject;

    protected function setUp(): void
    {
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->activityLoggerService = $this->createMock(ActivityLoggerService::class);
        $this->sessionTokenRepository = $this->createMock(SessionTokenRepository::class);
        $this->logger = $this->createMock(Logger::class);

        $this->subject = new TaskStatusUpdater(
            $this->taskRepository,
            $this->activityLoggerService,
            $this->sessionTokenRepository,
            $this->logger
        );
    }

    public function testUpdateStatusWithoutTasksDoesNotCallRepository(): void
    {
        $this->taskRepository->expects(self::never())
            ->method('bulkUpdateStatusByIds');

        $this->activityLoggerService->expects(self::never())
            ->method('logTasksAction');

        $this->subject->updateStatus(Task::STATUS_SCORED);
    }

    public function testUpdateStatusSubmittedUpdatesTasksAndRepository(): void
    {
        $task1 = $this->createTaskMock('task-1', 'session-token-1', 'user-1', 'tenant-1');
        $task2 = $this->createTaskMock('task-2', 'session-token-1', 'user-1', 'tenant-1');

        $task1->expects(self::once())->method('setStatus')->with(Task::STATUS_SUBMITTED);
        $task2->expects(self::once())->method('setStatus')->with(Task::STATUS_SUBMITTED);

        $task1->expects(self::once())->method('setSubmittedAt')->with(self::isInstanceOf(DateTimeInterface::class));
        $task2->expects(self::once())->method('setSubmittedAt')->with(self::isInstanceOf(DateTimeInterface::class));

        $this->taskRepository->expects(self::once())
            ->method('bulkUpdateStatusByIds')
            ->with(
                ['task-1', 'task-2'],
                Task::STATUS_SUBMITTED,
                self::isInstanceOf(DateTimeInterface::class)
            );

        $this->taskRepository->expects(self::once())
            ->method('findFirstSessionTokenIdByTaskIds')
            ->with(['task-1', 'task-2'])
            ->willReturn('session-token-1');

        $sessionToken = $this->createSessionTokenMock('user-1', 'tenant-1', false);

        $this->sessionTokenRepository->expects(self::once())
            ->method('findById')
            ->willReturn($sessionToken);

        $this->activityLoggerService->expects(self::once())
            ->method('logTasksAction')
            ->with(
                ActivityLoggerService::ACTION_STATUS_UPDATE,
                'user-1',
                false,
                'tenant-1',
                $task1,
                $task2
            );

        $this->subject->updateStatusSubmitted($task1, $task2);
    }

    public function testUpdateStatusSubmittedWithAdministrativeSessionLogsAdminAction(): void
    {
        $task = $this->createTaskMock('task-1', 'session-token-1', 'user-1', 'tenant-1');
        $task->expects(self::once())->method('setStatus')->with(Task::STATUS_SUBMITTED);
        $task->expects(self::once())->method('setSubmittedAt')->with(self::isInstanceOf(DateTimeInterface::class));

        $this->taskRepository->expects(self::once())
            ->method('bulkUpdateStatusByIds');

        $this->taskRepository->expects(self::once())
            ->method('findFirstSessionTokenIdByTaskIds')
            ->with(['task-1'])
            ->willReturn('session-token-1');

        $sessionToken = $this->createSessionTokenMock('user-1', 'tenant-1', true);

        $this->sessionTokenRepository->expects(self::once())
            ->method('findById')
            ->willReturn($sessionToken);

        $this->activityLoggerService->expects(self::once())
            ->method('logTasksAction')
            ->with(
                ActivityLoggerService::ACTION_STATUS_UPDATE,
                'user-1',
                true,
                'tenant-1',
                $task
            );

        $this->subject->updateStatusSubmitted($task);
    }

    public function testUpdateStatusScoredDoesNotSetSubmittedAt(): void
    {
        $task = $this->createTaskMock('task-1', 'session-token-1', 'user-1', 'tenant-1');
        $task->expects(self::once())->method('setStatus')->with(Task::STATUS_SCORED);
        $task->expects(self::never())->method('setSubmittedAt');

        $this->taskRepository->expects(self::once())
            ->method('bulkUpdateStatusByIds')
            ->with(
                ['task-1'],
                Task::STATUS_SCORED,
                null
            );

        $this->taskRepository->expects(self::once())
            ->method('findFirstSessionTokenIdByTaskIds')
            ->with(['task-1'])
            ->willReturn('session-token-1');

        $sessionToken = $this->createSessionTokenMock('user-1', 'tenant-1', false);

        $this->sessionTokenRepository->expects(self::once())
            ->method('findById')
            ->willReturn($sessionToken);

        $this->activityLoggerService->expects(self::once())
            ->method('logTasksAction')
            ->with(
                ActivityLoggerService::ACTION_STATUS_UPDATE,
                'user-1',
                false,
                'tenant-1',
                $task
            );

        $this->subject->updateStatusScored($task);
    }

    public function testNoActivityLogGeneratedWhenActivityLoggerThrows(): void
    {
        $task = $this->createTaskMock('task-1', 'session-token-1', 'user-1', 'tenant-1');
        $task->expects(self::once())->method('setStatus')->with(Task::STATUS_CANCELLED);

        $this->taskRepository->expects(self::once())
            ->method('bulkUpdateStatusByIds')
            ->with(['task-1'], Task::STATUS_CANCELLED, null);

        $this->taskRepository->expects(self::once())
            ->method('findFirstSessionTokenIdByTaskIds')
            ->with(['task-1'])
            ->willReturn('session-token-1');

        $sessionToken = $this->createSessionTokenMock('user-1', 'tenant-1', false);

        $this->sessionTokenRepository->expects(self::once())
            ->method('findById')
            ->willReturn($sessionToken);

        $this->activityLoggerService->expects(self::once())
            ->method('logTasksAction')
            ->willThrowException(new \Error('Typed property App\\Domain\\Entity\\Task::$userId must not be accessed before initialization'));

        $this->logger->expects(self::once())
            ->method('info')
            ->with(
                'Activity log entry will not be generated for tasks task-1 on bulk status update to \'cancelled\': Typed property App\Domain\Entity\Task::$userId must not be accessed before initialization'
            );

        $this->subject->updateStatusCancelled($task);
    }

    public function testNoActivityLogGeneratedWhenTaskHasNoSessionToken(): void
    {
        $task = $this->createTaskMock('task-1', null, 'user-1', 'tenant-1');
        $task->expects(self::once())->method('setStatus')->with(Task::STATUS_SCORED);
        $task->expects(self::never())->method('setSubmittedAt');

        $this->taskRepository->expects(self::once())
            ->method('bulkUpdateStatusByIds')
            ->with(
                ['task-1'],
                Task::STATUS_SCORED,
                null
            );

        $this->taskRepository->expects(self::once())
            ->method('findFirstSessionTokenIdByTaskIds')
            ->with(['task-1'])
            ->willReturn(null);

        $this->logger->expects(self::once())
            ->method('info')
            ->with(
                'Session token for tasks task-1 was not found on bulk status update to \'scored\'. Activity log entry will not be generated.'
            );

        $this->sessionTokenRepository->expects(self::never())->method('findById');
        $this->activityLoggerService->expects(self::never())->method('logTasksAction');

        $this->subject->updateStatusScored($task);
    }

    private function createTaskMock(string $taskId, ?string $sessionTokenId, string $userId, string $tenantId): Task&MockObject
    {
        $task = $this->createMock(Task::class);
        $task->method('getId')->willReturn(new TaskId($taskId));
        $task->method('getSessionTokenId')->willReturn($sessionTokenId);
        $task->method('getUserId')->willReturn($userId);
        $task->method('getTenantId')->willReturn($tenantId);

        return $task;
    }

    private function createSessionTokenMock(string $userId, string $tenantId, bool $isAdministrative): SessionToken&MockObject
    {
        $sessionToken = $this->createMock(SessionToken::class);
        $sessionToken->method('getUserId')->willReturn($userId);
        $sessionToken->method('getTenantId')->willReturn($tenantId);
        $sessionToken->method('isAdministrative')->willReturn($isAdministrative);

        return $sessionToken;
    }
}
