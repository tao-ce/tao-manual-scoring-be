<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Paginator;

use App\Domain\Collection\ItemCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;

readonly class SingleTaskPaginator
{
    public function __construct(
        private Task $currentTask,
        private ?TaskCollection $linkedTasks,
        private int $position,
        private ?Task $previousTask,
        private ?Task $nextTask,
        private int $numberOfTasks,
        private int $numberOfScoredTasks,
        private int $numberOfSubmittedTasks,
        private ItemCollection $orderedItems,
        private TestCollection $orderedTests,
        private ?DeliveryExecutionScoring $deliveryExecutionScoring,
        private ?array $linkedTasksDeliveryExecutionScoring
    ) { }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getPreviousTask(): ?Task
    {
        return $this->previousTask;
    }

    public function getNextTask(): ?Task
    {
        return $this->nextTask;
    }

    public function getNumberOfTasks(): int
    {
        return $this->numberOfTasks;
    }

    public function getNumberOfScoredTasks(): int
    {
        return $this->numberOfScoredTasks;
    }

    public function getNumberOfSubmittedTasks(): int
    {
        return $this->numberOfSubmittedTasks;
    }

    public function getCurrentTask(): Task
    {
        return $this->currentTask;
    }

    public function getLinkedTasks(): ?TaskCollection
    {
        return $this->linkedTasks;
    }

    public function getOrderedItems(): ItemCollection
    {
        return $this->orderedItems;
    }

    public function getOrderedTests(): TestCollection
    {
        return $this->orderedTests;
    }

    public function getDeliveryExecutionScoring(): ?DeliveryExecutionScoring
    {
        return $this->deliveryExecutionScoring;
    }

    public function getLinkedTasksDeliveryExecutionScoring(): ?array
    {
        return $this->linkedTasksDeliveryExecutionScoring;
    }
}
