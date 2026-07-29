<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Paginator\Factory;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Paginator\TasksPaginator;
use App\Repository\Query\TaskListQueryCriteria;
use App\Repository\TaskRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;

class TasksPaginatorFactory
{
    private TaskRepository $taskRepository;

    public function __construct(TaskRepository $taskRepository)
    {
        $this->taskRepository = $taskRepository;
    }

    /**
     * @throws NonUniqueResultException
     * @throws NoResultException
     */
    public function create(
        TaskListQueryCriteria $queryCriteria,
        bool $isAppeal,
        ?array $scorersToReview = null
    ): TasksPaginator
    {
        $tasks = $this->taskRepository->findByCriteria($queryCriteria, $isAppeal);

        return new TasksPaginator(
            $queryCriteria,
            $this->taskRepository->countByCriteria($queryCriteria),
            $tasks,
            $this->getLinkedTasks($tasks, $scorersToReview)
        );
    }

    /** @return TaskCollection[] */
    private function getLinkedTasks(TaskCollection $tasks, ?array $scorersToReview): array
    {
        return (new ArrayCollection($tasks->getReviewTasks()->toArray()))
            ->map(
                function (Task $task) use ($scorersToReview): ?TaskCollection {
                    $linkedTasks = $this->taskRepository->findLinkedTasks(
                        $task,
                        $scorersToReview
                    );
                    if ($linkedTasks->isEmpty()) {
                        return null;
                    }

                    return $linkedTasks;
                }
            )
            ->filter(
                static function (?TaskCollection $linkedTasks): bool {
                    return !is_null($linkedTasks);
                }
            )
            ->toArray();
    }
}
