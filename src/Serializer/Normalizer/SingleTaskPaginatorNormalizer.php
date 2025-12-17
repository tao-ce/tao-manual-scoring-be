<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Serializer\Normalizer;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Item;
use App\Domain\Entity\Task;
use App\Paginator\SingleTaskPaginator;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class SingleTaskPaginatorNormalizer implements NormalizerInterface
{
    private TaskNormalizer $taskNormalizer;

    public function __construct(TaskNormalizer $taskNormalizer)
    {
        $this->taskNormalizer = $taskNormalizer;
    }

    /** @param SingleTaskPaginator $singleTaskPaginator */
    public function normalize(
        $singleTaskPaginator,
        string $format = null,
        array $context = []
    ): array {
        $task = $singleTaskPaginator->getCurrentTask();

        $previousTask = $singleTaskPaginator->getPreviousTask();
        $nextTask = $singleTaskPaginator->getNextTask();

        $normalizedData = [
            '_meta' => [
                'position' => $singleTaskPaginator->getPosition(),
                'prevTaskId' => $previousTask?->getId()->asString(),
                'prevTaskDeliveryId' => $previousTask?->getItem()->getId()->asString(),
                'nextTaskId' => $nextTask?->getId()->asString(),
                'nextTaskDeliveryId' => $nextTask?->getItem()->getId()->asString(),
                'nrOfTasks' => $singleTaskPaginator->getNumberOfTasks(),
                'totalScored' => $singleTaskPaginator->getNumberOfScoredTasks(),
                'orderedItems' => array_map(
                    [$this, 'normalizeItem'],
                    $singleTaskPaginator->getOrderedItems()->getValues()
                ),

            ],
            'data' => $this->normalizeSingleTask($task, $context),
        ];

        $linkedTasks = $singleTaskPaginator->getLinkedTasks();
        if ($linkedTasks && !$linkedTasks->isEmpty()) {
            $normalizedData['_meta']['linkedTasks'] = $this->normalizeLinkedTasks($linkedTasks, $context);
        }

        $normalizedData['_meta']['deliveryExecutionScoring'] =
            $this->normalizeDeliveryExecutionScoring($singleTaskPaginator->getDeliveryExecutionScoring(), $task);


        return $normalizedData;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof SingleTaskPaginator;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            SingleTaskPaginator::class => true
        ];
    }

    private function normalizeLinkedTasks(TaskCollection $tasks, array $context = []): array
    {
        return (new ArrayCollection($tasks->toArray()))
            ->map(
                function (Task $task) use ($context): array {
                    return $this->normalizeTask($task, TaskNormalizer::CONTEXT_VIEW_LINKED_TASK, $context);
                }
            )
            ->getValues();
    }

    private function normalizeSingleTask(Task $task, array $context = []): array
    {
        return $this->normalizeTask($task, TaskNormalizer::CONTEXT_VIEW_SINGLE, $context);
    }

    private function normalizeTask(Task $task, string $contextView, array $context = []): array
    {
        return $this->taskNormalizer->normalize(
            $task,
            null,
            array_merge($context, [TaskNormalizer::CONTEXT_VIEW => $contextView])
        );
    }

    private function normalizeItem(Item $item): array
    {
        return [
            'id' => $item->getId()->asString(),
            'qtiIdentifier' => $item->getQtiIdentifier(),
            'deliveryId' => $item->getId()->asString()
        ];
    }

    private function normalizeDeliveryExecutionScoring(?DeliveryExecutionScoring $deliveryExecutionScoring, Task $task): array
    {
        return [
            'id' => $deliveryExecutionScoring?->getId()->asString(),
            'note' => $deliveryExecutionScoring?->getNote(),
            'suspicious' => $deliveryExecutionScoring?->isSuspicious(),
            'suspiciousNote' => $deliveryExecutionScoring?->getSuspiciousNote(),
            'deliveryExecutionId' => $deliveryExecutionScoring?->getTaoDeliveryExecutionId() ?? $task->getItemAttempt()->getTaoDeliveryExecutionId(),
        ];
    }
}
