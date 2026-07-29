<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\TaskSubmission;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskSubmission;
use App\Factory\TaskSubmissionFactory;
use App\Repository\TaskSubmissionRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringGetter;
use Psr\Log\LoggerInterface;
use Ulid\Ulid;

readonly class TaskSubmissionCreator
{
    public function __construct(
        private TaskSubmissionFactory            $submissionFactory,
        private TaskSubmissionRepository         $taskSubmissionRepository,
        private DeliveryExecutionScoringGetter   $deliveryExecutionScoringGetter,
        private LoggerInterface                  $logger,
    ) { }

    public function createTasksSubmissionsFromTasks(TaskCollection $tasks): void
    {
        $submissionId = (string)Ulid::generate();
        $deliveryExecutionScoringMap = $this->preloadDeliveryExecutionScoringMap($tasks);

        /** @var Task $task */
        foreach ($tasks as $task) {
            $taskSubmission = $this->createTaskSubmissionFromTask($task, $submissionId, $deliveryExecutionScoringMap);
            $this->taskSubmissionRepository->persist($taskSubmission);
        }

        $this->taskSubmissionRepository->flush();
    }

    private function createTaskSubmissionFromTask(Task $task, string $submissionId, array $deliveryExecutionScoringMap): TaskSubmission
    {
        $deliveryExecutionScoring = $this->getDeliveryExecutionScoringForTask($task, $deliveryExecutionScoringMap);

        $taskSubmission = $this->submissionFactory->createFromTask($task, $submissionId, $deliveryExecutionScoring);

        $this->logger->debug(
            sprintf(
                '[T:%s] TaskSubmission for Task with ID %s (assigned to User "%s") is successfully created',
                $task->getTenantId(),
                $task->getId()->asString(),
                $task->getUserId()
            )
        );

        return $taskSubmission;
    }

    /**
     * @return array<string, array<string, array<string, \App\Domain\Entity\DeliveryExecutionScoring|null>>>
     */
    private function preloadDeliveryExecutionScoringMap(TaskCollection $tasks): array
    {
        $idsByAppealAndUser = [];
        foreach ($tasks as $task) {
            $mapKey = $task->isAppeal() ? 'appeal' : 'normal';
            $userId = $task->getUserId();
            $idsByAppealAndUser[$mapKey][$userId][] = $task->getTaoDeliveryExecutionId();
        }

        $map = [
            'normal' => [],
            'appeal' => [],
        ];

        foreach (['normal' => false, 'appeal' => true] as $mapKey => $appeal) {
            foreach ($idsByAppealAndUser[$mapKey] ?? [] as $userId => $deliveryExecutionIds) {
                $scorings = $this->deliveryExecutionScoringGetter->getDeliveryExecutionScoringBatch(
                    array_values(array_unique($deliveryExecutionIds)),
                    $userId,
                    $appeal
                );

                foreach ($scorings as $scoring) {
                    $map[$mapKey][$userId][$scoring->getTaoDeliveryExecutionId()] = $scoring;
                }
            }
        }

        return $map;
    }

    private function getDeliveryExecutionScoringForTask(Task $task, array &$deliveryExecutionScoringMap): ?\App\Domain\Entity\DeliveryExecutionScoring
    {
        $mapKey = $task->isAppeal() ? 'appeal' : 'normal';
        $userId = $task->getUserId();
        $taoDeliveryExecutionId = $task->getTaoDeliveryExecutionId();

        $userMap = $deliveryExecutionScoringMap[$mapKey][$userId] ?? [];
        if (array_key_exists($taoDeliveryExecutionId, $userMap)) {
            return $userMap[$taoDeliveryExecutionId];
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] DeliveryExecutionScoring not found for TaskId `%s`, user `%s`, taoDeliveryExecutionId `%s`, appeal=%s',
                $task->getTenantId(),
                $task->getId()->asString(),
                $userId,
                $taoDeliveryExecutionId,
                $task->isAppeal() ? 'true' : 'false'
            )
        );

        // Null-cache locally to avoid repeated lookups/logging for the same missing key.
        $deliveryExecutionScoringMap[$mapKey][$userId][$taoDeliveryExecutionId] = null;

        return null;
    }
}
