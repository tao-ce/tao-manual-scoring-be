<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\TaskSubmission;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskSubmission;
use App\Domain\ValueObject\Id\TaskId;
use App\Factory\TaskSubmissionFactory;
use App\Model\TaskScore\TaskScoreCollection;
use App\Repository\TaskSubmissionRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringGetter;
use App\Service\TaskSubmission\TaskSubmissionCreator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class TaskSubmissionCreatorTest extends TestCase
{
    public function testCreateTasksSubmissionsFromTasksPersistsInLoopAndFlushesOnce(): void
    {
        $factory = $this->createMock(TaskSubmissionFactory::class);
        $repository = $this->createMock(TaskSubmissionRepository::class);
        $getter = $this->createMock(DeliveryExecutionScoringGetter::class);
        $logger = $this->createMock(LoggerInterface::class);

        $task = $this->createMock(Task::class);
        $taskId = new TaskId('task-1');

        $task->method('getTaoDeliveryExecutionId')->willReturn('delivery-1');
        $task->method('getUserId')->willReturn('user-1');
        $task->method('isAppeal')->willReturn(false);
        $task->method('getTenantId')->willReturn('tenant-1');
        $task->method('getId')->willReturn($taskId);

        $tasks = new TaskCollection([$task]);

        $scoring = new DeliveryExecutionScoring('user-1', 'delivery-1', null, false, null, false, null, false);

        $getter->expects(self::once())
            ->method('getDeliveryExecutionScoringBatch')
            ->with(['delivery-1'], 'user-1', false)
            ->willReturn([$scoring]);

        $taskSubmission = $this->createMock(TaskSubmission::class);
        $taskSubmission->method('getTaskScores')->willReturn(new TaskScoreCollection());
        $taskSubmission->method('getScoredAt')->willReturn(null);
        $taskSubmission->method('getSubmittedAt')->willReturn(null);
        $taskSubmission->method('getNote')->willReturn(null);
        $taskSubmission->method('isBookmarked')->willReturn(false);
        $taskSubmission->method('getOrderNumber')->willReturn(1);
        $taskSubmission->method('getHighlights')->willReturn([]);
        $taskSubmission->method('isSuspicious')->willReturn(false);
        $taskSubmission->method('hasNotEnoughBasisForAssessment')->willReturn(false);

        $factory->expects(self::once())
            ->method('createFromTask')
            ->with($task, self::isType('string'), $scoring)
            ->willReturn($taskSubmission);

        $repository->expects(self::once())
            ->method('persist')
            ->with($taskSubmission);
        $repository->expects(self::once())
            ->method('flush');

        $subject = new TaskSubmissionCreator($factory, $repository, $getter, $logger);

        $subject->createTasksSubmissionsFromTasks($tasks);
    }
}
