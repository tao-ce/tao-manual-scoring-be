<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Paginator\Factory;

use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Paginator\SingleTaskPaginator;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\TaskRepository;
use LogicException;

readonly class SingleTaskPaginatorFactory
{
    public function __construct(
        private TaskRepository $taskRepository,
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
    )
    { }

    public function create(Task $currentTask, User $user): SingleTaskPaginator
    {
        $assigneeTasks = $this->getAssigneeTasks($currentTask, $user);
        $position = $this->getNextTaskIndex($currentTask, $assigneeTasks);
        $numberOfTasks = $assigneeTasks->count();
        $numberOfScoredTasks = $assigneeTasks->getScored()->count();

        $linkedTasks = $this->getLinkedTasks($currentTask);

        return new SingleTaskPaginator(
            $currentTask,
            $linkedTasks,
            $position,
            $this->getPreviousTask($currentTask, $assigneeTasks),
            $this->getNextTask($currentTask, $assigneeTasks),
            $numberOfTasks,
            $numberOfScoredTasks,
            $this->getOrderedItems($assigneeTasks),
            $this->getDeliveryExecutionScoring($currentTask, $user)
        );
    }

    private function getAssigneeTasks(Task $currentTask, User $user): TaskCollection
    {
        return $this->taskRepository->getAssigneeTasksWithUserLti($currentTask, $user);
    }

    private function getPreviousTask(Task $currentTask, TaskCollection $tasks): ?Task
    {
        $previousTaskIndex = $this->getPreviousTaskIndex($currentTask, $tasks);
        if ($previousTaskIndex < 0) {
            return null;
        }
        $tasksFromCollection = $tasks->getValues();

        return $tasksFromCollection[$previousTaskIndex] ?? null;
    }

    private function getNextTask(Task $currentTask, TaskCollection $tasks): ?Task
    {
        $nextTaskIndex = $this->getNextTaskIndex($currentTask, $tasks);
        if ($nextTaskIndex > ($tasks->count() - 1)) {
            return null;
        }
        $tasksFromCollection = $tasks->getValues();

        return $tasksFromCollection[$nextTaskIndex] ?? null;
    }

    private function getCurrentTaskIndex(Task $currentTask, TaskCollection $tasks): int
    {
        $index = array_search($currentTask->getId()->asString(), $tasks->getKeys(), true);

        if (false === $index) {
            throw new LogicException('Unable to find current task in the tasks list');
        }

        return $index;
    }

    private function getPreviousTaskIndex(Task $currentTask, TaskCollection $tasks): int
    {
        try {
            return ($this->getCurrentTaskIndex($currentTask, $tasks) - 1);
        } catch (LogicException $exception) {
            return -1;
        }
    }

    private function getNextTaskIndex(Task $currentTask, TaskCollection $tasks): int
    {
        try {
            return ($this->getCurrentTaskIndex($currentTask, $tasks) + 1);
        } catch (LogicException $exception) {
            return 0;
        }
    }

    private function getLinkedTasks(Task $task): ?TaskCollection
    {
        return $task->isReview() ? $this->taskRepository->findLinkedTasks($task) : null;
    }

    private function getOrderedItems(TaskCollection $assigneeTasks): ItemCollection
    {
        return new ItemCollection(
            array_map(
                static function (Task $task) {
                    return $task->getItem();
                },
                $assigneeTasks->getValues()
            )
        );
    }

    private function getDeliveryExecutionScoring(Task $task, User $user): ?DeliveryExecutionScoring
    {
        try {
            return $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId(
                $task->getItemAttempt()->getTaoDeliveryExecutionId(),
                $user->getUsername()
            );
        } catch (DeliveryExecutionScoringNotFoundException $e)
        {
            return null;
        }
    }
}
