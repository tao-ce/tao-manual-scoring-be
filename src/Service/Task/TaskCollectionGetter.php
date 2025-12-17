<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;

readonly class TaskCollectionGetter
{
    public function getSubmittableTasks(TaskCollection $tasks): TaskCollection
    {
        $submittableTasks = new TaskCollection();
        foreach ($tasks->getValues() as $task) {
            if ($this->isSubmittableTask($task)) {
                $submittableTasks->add($task);
            }
        }

        return $submittableTasks;
    }

    private function isSubmittableTask(Task $task): bool
    {
        return $task->areAllOutcomeDeclarationScored();
    }
}
