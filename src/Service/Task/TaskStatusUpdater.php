<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Entity\Task;
use App\Repository\TaskRepository;
use Carbon\Carbon;

class TaskStatusUpdater
{
    private TaskRepository $taskRepository;

    public function __construct(TaskRepository $taskRepository)
    {
        $this->taskRepository = $taskRepository;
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

    public function updateStatusCancelled(Task ...$task): void
    {
        $this->updateStatus(Task::STATUS_CANCELLED, ...$task);
    }

    public function updateStatus(string $status, Task ...$tasks): void
    {
        if (empty($tasks)) {
            return;
        }

        foreach ($tasks as $task) {
            $task->setStatus($status);

            if($status === Task::STATUS_SUBMITTED) {
                $task->setSubmittedAt(Carbon::now());
            }

            $this->taskRepository->persist($task);
        }

        $this->taskRepository->flush();
    }
}
