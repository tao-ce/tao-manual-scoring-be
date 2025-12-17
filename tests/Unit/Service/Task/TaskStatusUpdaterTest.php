<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Entity\Task;
use App\Repository\TaskRepository;
use App\Service\Task\TaskStatusUpdater;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

final class TaskStatusUpdaterTest extends TestCase
{
    private TaskRepository $taskRepositoryMock;
    private TaskStatusUpdater $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::now());
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->subject = new TaskStatusUpdater($this->taskRepositoryMock);
    }

    public function testUpdateStatusWithoutTask(): void
    {
        $this->taskRepositoryMock
            ->expects(self::never())
            ->method('persist');

        $this->taskRepositoryMock
            ->expects(self::never())
            ->method('flush');

        $this->subject->updateStatus('scored');
    }

    public function testUpdateStatusSubmitted(): void
    {
        $taskMock = $this->createMock(Task::class);
        $taskMock
            ->expects(self::once())
            ->method('setStatus')
            ->with('submitted');
        $taskMock
            ->expects(self::once())
            ->method('setSubmittedAt')
            ->with(Carbon::now());

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($taskMock);
        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->updateStatusSubmitted($taskMock);
    }

    public function testUpdateStatusSubmitting(): void
    {
        $taskMock = $this->createMock(Task::class);
        $taskMock
            ->expects(self::once())
            ->method('setStatus')
            ->with('submitting');
        $taskMock
            ->expects(self::any())
            ->method('setSubmittedAt')
            ->with(Carbon::now());

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($taskMock);
        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->updateStatusSubmitting($taskMock);
    }

    public function testUpdateStatusScored(): void
    {
        $taskMock = $this->createMock(Task::class);
        $taskMock
            ->expects(self::once())
            ->method('setStatus')
            ->with('scored');
        $taskMock
            ->expects(self::any())
            ->method('setSubmittedAt')
            ->with(Carbon::now());

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($taskMock);
        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $this->subject->updateStatusScored($taskMock);
    }
}
