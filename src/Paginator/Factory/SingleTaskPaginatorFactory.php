<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Paginator\Factory;

use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestCollection;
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
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository
    ) { }

    public function create(
        Task $currentTask,
        User $user,
        ?array $scorersToReview = null,
        bool $isReadOnly = false
    ): SingleTaskPaginator
    {
        $assigneeTasks = $this->getAssigneeTasks($currentTask, $user, $isReadOnly);
        $position = $this->getNextTaskIndex($currentTask, $assigneeTasks);
        $numberOfTasks = $assigneeTasks->count();
        $numberOfScoredTasks = $assigneeTasks->getScored()->count();
        $numberOfSubmittedTasks = $assigneeTasks->getSubmitted()->count();

        $linkedTasks = $this->getLinkedTasks($currentTask, $scorersToReview);

        return new SingleTaskPaginator(
            $currentTask,
            $linkedTasks,
            $position,
            $this->getPreviousTask($currentTask, $assigneeTasks),
            $this->getNextTask($currentTask, $assigneeTasks),
            $numberOfTasks,
            $numberOfScoredTasks,
            $numberOfSubmittedTasks,
            $this->getOrderedItems($assigneeTasks),
            $this->getOrderedTests($assigneeTasks),
            $this->getDeliveryExecutionScoring($currentTask, $user),
            $this->getLinkedTasksDeliveryExecutionScoring($currentTask, $scorersToReview)
        );
    }

    private function getAssigneeTasks(Task $currentTask, User $user, bool $isReadOnly = false): TaskCollection
    {
        return $this->taskRepository->getAssigneeTasksWithUserLti($currentTask, $user->getUsername(), $isReadOnly);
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

    private function getLinkedTasks(
        Task $task,
        ?array $scorersToReview = null
    ): ?TaskCollection
    {
        return $task->isReview() ? $this->taskRepository->findLinkedTasks($task, $scorersToReview) : null;
    }

    private function getOrderedItems(TaskCollection $assigneeTasks): ItemCollection
    {
        $items = [];

        /** @var Task $task */
        foreach ($assigneeTasks->getValues() as $task) {
            if (!$task->getItemAttempt()) {
                continue;
            }

            $item = $task->getItem();
            $itemId = $item->getId()->asString();

            if (!isset($items[$itemId])) {
                $items[$itemId] = $item;
            }
        }

        return new ItemCollection(array_values($items));
    }

    private function getOrderedTests(TaskCollection $assigneeTasks): TestCollection
    {
        $tests = [];

        /** @var Task $task */
        foreach ($assigneeTasks->getValues() as $task) {
            if (!$task->getTestAttempt()) {
                continue;
            }

            $test = $task->getTest();
            $testId = $test->getId()->asString();

            if (!isset($tests[$testId])) {
                $tests[$testId] = $test;
            }
        }

        return new TestCollection(array_values($tests));
    }

    private function getDeliveryExecutionScoring(Task $task, User $user): ?DeliveryExecutionScoring
    {
        try {
            return $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId(
                $task->getTaoDeliveryExecutionId(),
                $user->getUsername(),
                $task->isAppeal()
            );
        } catch (DeliveryExecutionScoringNotFoundException $e) {
            return null;
        }
    }

    public function getLinkedTasksDeliveryExecutionScoring(Task $currentTask, ?array $scorersToReview): ?array
    {
        if (empty($scorersToReview)) {
            return null;
        }

        $linkedTasksDeliveryExecutionScoring = [];
        foreach ($scorersToReview as $scorer) {
            $linkedTasksDeliveryExecutionScoring[] = $this->getDeliveryExecutionScoring($currentTask, new User($scorer));
        }

        return $linkedTasksDeliveryExecutionScoring;
    }
}
