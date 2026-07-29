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
use App\Domain\Entity\Test;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Paginator\SingleTaskPaginator;
use App\Repository\SessionTokenRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class SingleTaskPaginatorNormalizer implements NormalizerInterface
{
    private TaskNormalizer $taskNormalizer;
    private SessionTokenRepository $sessionTokenRepository;

    public function __construct(TaskNormalizer $taskNormalizer, SessionTokenRepository $sessionTokenRepository)
    {
        $this->taskNormalizer = $taskNormalizer;
        $this->sessionTokenRepository = $sessionTokenRepository;
    }

    /** @param SingleTaskPaginator $singleTaskPaginator */
    public function normalize(
        $singleTaskPaginator,
        ?string $format = null,
        array $context = []
    ): array {
        $task = $singleTaskPaginator->getCurrentTask();

        [$isAdministrative, $interrupted] = $this->getSessionTokenFlags($task);
        $previousTask = $singleTaskPaginator->getPreviousTask();
        $nextTask = $singleTaskPaginator->getNextTask();

        $meta = [
            'position' => $singleTaskPaginator->getPosition(),
            'prevTaskId' => $previousTask?->getId()->asString(),
            'prevTaskDeliveryId' => $previousTask?->getItemId() ?? $previousTask?->getTestId(),
            'nextTaskId' => $nextTask?->getId()->asString(),
            'nextTaskDeliveryId' => $nextTask?->getItemId() ?? $nextTask?->getTestId(),
            'nrOfTasks' => $singleTaskPaginator->getNumberOfTasks(),
            'totalScored' => $singleTaskPaginator->getNumberOfScoredTasks(),
            'totalSubmitted' => $singleTaskPaginator->getNumberOfSubmittedTasks(),
            'isAdministrative' => $isAdministrative,
            'interrupted' => $interrupted,
        ];

        if (!$singleTaskPaginator->getOrderedItems()->isEmpty()) {
            $meta['orderedItems'] = array_map(
                [$this, 'normalizeItem'],
                $singleTaskPaginator->getOrderedItems()->getValues()
            );
        }

        if (!$singleTaskPaginator->getOrderedTests()->isEmpty()) {
            $meta['orderedTests'] = array_map(
                [$this, 'normalizeTest'],
                $singleTaskPaginator->getOrderedTests()->getValues()
            );
        }

        $normalizedData = [
            '_meta' => $meta,
            'data' => $this->normalizeSingleTask($task, $context),
        ];

        $linkedTasks = $singleTaskPaginator->getLinkedTasks();
        if ($linkedTasks && !$linkedTasks->isEmpty()) {
            $normalizedData['_meta']['linkedTasks'] = $this->normalizeLinkedTasks($linkedTasks, $context);
            $linkedTasksDeliveryExecutionScoring = $singleTaskPaginator->getLinkedTasksDeliveryExecutionScoring() ?? [];
            $normalizedData['_meta']['linkedTasksDeliveryExecutionScoring'] = [];
            foreach ($linkedTasksDeliveryExecutionScoring as $linkedTaskDeliveryExecutionScoring) {
                $normalizedData['_meta']['linkedTasksDeliveryExecutionScoring'][] =
                    $this->normalizeDeliveryExecutionScoring($linkedTaskDeliveryExecutionScoring, $task);
            }
        }

        $normalizedData['_meta']['deliveryExecutionScoring'] =
            $this->normalizeDeliveryExecutionScoring($singleTaskPaginator->getDeliveryExecutionScoring(), $task);


        return $normalizedData;
    }

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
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

    private function normalizeTest(Test $test): array
    {
        return [
            'id' => $test->getId()->asString(),
            'qtiIdentifier' => $test->getTestQtiIdentifier(),
            'deliveryId' => $test->getId()->asString()
        ];
    }

    private function normalizeDeliveryExecutionScoring(?DeliveryExecutionScoring $deliveryExecutionScoring, Task $task): array
    {
        return [
            'id' => $deliveryExecutionScoring?->getId()->asString(),
            'userId' => $deliveryExecutionScoring?->getUserId(),
            'note' => $deliveryExecutionScoring?->getNote(),
            'suspicious' => $deliveryExecutionScoring?->isSuspicious(),
            'suspiciousNote' => $deliveryExecutionScoring?->getSuspiciousNote(),
            'notEnoughBasisForAssessment' => $deliveryExecutionScoring?->hasNotEnoughBasisForAssessment(),
            'notEnoughBasisForAssessmentNote' => $deliveryExecutionScoring?->getNotEnoughBasisForAssessmentNote(),
            'deliveryExecutionId' => $deliveryExecutionScoring?->getTaoDeliveryExecutionId() ?? $task->getTaoDeliveryExecutionId(),
        ];
    }

    private function getSessionTokenFlags(Task $task): array
    {
        $sessionTokenId = $task->getSessionTokenId();

        if (null === $sessionTokenId) {
            return [false, false];
        }

        try {
            $sessionToken = $this->sessionTokenRepository->findById(new SessionTokenId($sessionTokenId));
            return [$sessionToken->isAdministrative(), $sessionToken->isInterrupted()];
        } catch (SessionTokenNotFoundException $e) {
            return [false, false];
        }
    }
}
