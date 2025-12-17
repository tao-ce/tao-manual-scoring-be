<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\TaskSubmission;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskSubmission;
use App\Factory\TaskSubmissionFactory;
use App\Repository\TaskSubmissionRepository;
use Psr\Log\LoggerInterface;
use Ulid\Ulid;

readonly class TaskSubmissionCreator
{
    public function __construct(
        private TaskSubmissionFactory            $submissionFactory,
        private TaskSubmissionRepository         $taskSubmissionRepository,
        private LoggerInterface                  $logger,
    ) { }

    public function createTasksSubmissionsFromTasks(TaskCollection $tasks): void
    {
        $submissionId = (string)Ulid::generate();

        /** @var Task $task */
        foreach ($tasks as $task) {
            $this->createTaskSubmissionFromTask($task, $submissionId);
        }
    }

    private function createTaskSubmissionFromTask(Task $task, string $submissionId): TaskSubmission
    {
        $taskSubmission = $this->submissionFactory->createFromTask($task, $submissionId);

        $this->taskSubmissionRepository->persist($taskSubmission);
        $this->taskSubmissionRepository->flush();

        $this->logger->debug(
            sprintf(
                '[T:%s] TaskSubmission with ID %s from Task with ID %s (assigned to User "%s") is successfully created',
                $submissionId,
                $task->getItem()->getTenantId(),
                $task->getId()->asString(),
                $task->getUserId()
            )
        );

        return $taskSubmission;
    }
}
