<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Paginator\TasksPaginator;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class TasksPaginatorNormalizer implements NormalizerInterface
{
    private TaskNormalizer $taskNormalizer;

    public function __construct(TaskNormalizer $taskNormalizer)
    {
        $this->taskNormalizer = $taskNormalizer;
    }

    /** @param TasksPaginator $taskPaginator */
    public function normalize(
        $taskPaginator,
        ?string $format = null,
        array $context = []
    ): array {
        $criteria = $taskPaginator->getCriteria();

        $normalizedData = [
            '_pagination' => [
                'limit' => $criteria->getLimit(),
                'offset' => $criteria->getOffset(),
                'numTotal' => $taskPaginator->getNumTotal(),
            ],
            'data' => $this->normalizeTasks($taskPaginator->getTasks(), $context),
        ];

        $linkedTasks = $taskPaginator->getLinkedTasks();
        if (!empty($linkedTasks)) {
            $normalizedData['_meta']['linkedTasks'] = $this->normalizeLinkedTasks($linkedTasks, $context);
        }

        return $normalizedData;
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof TasksPaginator;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            TasksPaginator::class => true
        ];
    }

    private function normalizeLinkedTasks(array $linkedTasks, array $context = []): array
    {
        return (new ArrayCollection($linkedTasks))
            ->map(function (TaskCollection $tasks) use ($context): array {
                return (new ArrayCollection($tasks->toArray()))
                    ->map(function (Task $task) use ($context): array {
                        return $this->normalizeTask($task, TaskNormalizer::CONTEXT_VIEW_LINKED_TASK, $context);
                    })
                    ->toArray();
            })
            ->toArray();
    }

    private function normalizeTasks(TaskCollection $tasks, array $context = []): array
    {
        return (new ArrayCollection($tasks->toArray()))
            ->map(function (Task $task) use ($context): array {
                return $this->normalizeTask($task, TaskNormalizer::CONTEXT_VIEW_LIST, $context);
            })
            ->getValues();
    }

    private function normalizeTask(Task $task, string $contextView, array $context = []): array
    {
        return $this->taskNormalizer->normalize(
            $task,
            null,
            array_merge($context, [TaskNormalizer::CONTEXT_VIEW => $contextView])
        );
    }
}
