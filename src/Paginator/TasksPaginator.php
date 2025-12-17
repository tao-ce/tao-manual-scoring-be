<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Paginator;

use App\Domain\Collection\TaskCollection;
use App\Repository\Query\TaskListQueryCriteria;

class TasksPaginator
{
    private TaskListQueryCriteria $criteria;
    private int $numTotal;
    private TaskCollection $tasks;
    private array $linkedTasks;

    public function __construct(
        TaskListQueryCriteria $criteria,
        int $numTotal,
        TaskCollection $tasks,
        array $linkedTasks
    ) {
        $this->criteria = $criteria;
        $this->numTotal = $numTotal;
        $this->tasks = $tasks;
        $this->linkedTasks = $linkedTasks;
    }

    public function getCriteria(): TaskListQueryCriteria
    {
        return $this->criteria;
    }

    public function getNumTotal(): int
    {
        return $this->numTotal;
    }

    public function getTasks(): TaskCollection
    {
        return $this->tasks;
    }

    /** @return TaskCollection[] */
    public function getLinkedTasks(): array
    {
        return $this->linkedTasks;
    }
}
