<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Service\Log\ActivityLoggerService;
use Carbon\Carbon;
use Psr\Log\LoggerInterface;

readonly class TaskStatusUpdater
{
    public function __construct(
        private TaskRepository $taskRepository,
        private ActivityLoggerService $activityLoggerService,
        private SessionTokenRepository $sessionTokenRepository,
        private LoggerInterface $logger
    )
    {
    }

    public function updateStatusSubmitted(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_SUBMITTED, ...$task);
    }

    public function updateStatusSubmitting(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_SUBMITTING, ...$task);
    }

    public function updateStatusScored(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_SCORED, ...$task);
    }

    public function updateStatusUnscored(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_UNSCORED, ...$task);
    }

    public function updateStatusCancelled(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_CANCELLED, ...$task);
    }

    public function updateStatus(string $status, Task ...$tasks): void
    {
        if (empty($tasks)) {
            return;
        }

        $submittedAt = $status === Task::STATUS_SUBMITTED ? Carbon::now() : null;
        $taskIds = [];
        foreach ($tasks as $task) {
            $taskIds[] = $task->getId()->asString();
            $task->setStatus($status);

            if ($submittedAt !== null) {
                $task->setSubmittedAt($submittedAt);
            }
        }

        $this->taskRepository->bulkUpdateStatusByIds($taskIds, $status, $submittedAt);

        $this->logStatusUpdateActivity($status, $taskIds, ...$tasks);
    }

    private function logStatusUpdateActivity(string $status, array $taskIds, Task ...$tasks): void
    {
        try {
            $sessionTokenId = $this->taskRepository->findFirstSessionTokenIdByTaskIds($taskIds);

            if (null === $sessionTokenId) {
                $this->logger->info(sprintf(
                    'Session token for tasks %s was not found on bulk status update to \'%s\'. Activity log entry will not be generated.',
                    implode(', ', $taskIds),
                    $status
                ));

                return;
            }

            $sessionToken = $this->sessionTokenRepository->findById(new SessionTokenId($sessionTokenId));

            $this->activityLoggerService->logTasksAction(
                ActivityLoggerService::ACTION_STATUS_UPDATE,
                $sessionToken->getUserId(),
                $sessionToken->isAdministrative(),
                $sessionToken->getTenantId(),
                ...$tasks
            );
        } catch (\Throwable $e) {
            $this->logger->info(sprintf(
                'Activity log entry will not be generated for tasks %s on bulk status update to \'%s\': %s',
                implode(', ', $taskIds),
                $status,
                $e->getMessage()
            ));
        }
    }
}
