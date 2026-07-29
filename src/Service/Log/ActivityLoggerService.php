<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Log;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Domain\Message\Event\ActivityLogEvent;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\TaskRepository;
use App\Service\User\TenantConfigurationProvider;
use Carbon\CarbonImmutable;
use Psr\Log\LoggerInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Messenger\MessageBusInterface;

readonly class ActivityLoggerService
{
    public const ACTION_GET = 'get';
    public const ACTION_GET_ALL = 'get_all';
    public const ACTION_UPDATE = 'update';
    public const ACTION_SUBMIT = 'submit';
    public const ACTION_STATUS_UPDATE = 'status_update';
    public const ACTION_ERROR = 'error';

    public const TAO_COMPONENT = 'tao-manual-scoring-be';
    public const ENTITY_TYPE_TASK = 'task';

    public function __construct(
        private MessageBusInterface $messageBus,
        private taskRepository $taskRepository,
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
        private TenantConfigurationProvider $tenantConfigurationProvider,
        private LoggerInterface $logger
    ) {}

    public function logTasksAction(
        string $action,
        string $userId,
        bool $isAdministrative = false,
        string $tenantId = null,
        Task ...$tasks
    ): void {
        if (!$this->isActivityLogEnabled($tenantId)) {
            return;
        }

        $resolvedAction = $isAdministrative ? "admin_{$action}" : $action;

        if (empty($tasks)) {
            return;
        }

        $referenceTask = $tasks[0];

        $deliveryExecutionScoring = $this->getDeliveryExecutionScoring(
            $referenceTask->getTaoDeliveryExecutionId(),
            $userId,
            $referenceTask->isAppeal()
        );

        $isFinallyMarkedAsSuspiciousOfCheating = $this->isFinallyMarkedAsSuspiciousOfCheating(
            $referenceTask,
            $userId,
            $isAdministrative,
            $deliveryExecutionScoring?->hasNotEnoughBasisForAssessment() ?? false
        );

        foreach ($tasks as $task) {
            $this->log(
                userId: $userId,
                action: $resolvedAction,
                entityType: self::ENTITY_TYPE_TASK,
                tenantId: $task->getTenantId(),
                entityId: $task->getId()->asString(),
                personalData: true,
                data: $this->getDataToStore(
                    $task,
                    $userId,
                    $deliveryExecutionScoring,
                    $isFinallyMarkedAsSuspiciousOfCheating,
                    $isAdministrative
                )
            );
        }

        return;
    }

    public function logTaskError(
        string $userId,
        string $tenantId,
        string $errorDetails
    ): void {
        $this->log(
            userId: $userId,
            action: self::ACTION_ERROR,
            entityType: self::ENTITY_TYPE_TASK,
            tenantId: $tenantId,
            errorDetails: $errorDetails,
            success: false,
            personalData: true
        );
    }

    private function log(
        string $userId,
        string $action,
        string $entityType,
        string $tenantId,
        ?string $entityId = null,
        ?string $errorDetails = null,
        bool $success = true,
        string $component = self::TAO_COMPONENT,
        bool $personalData = false,
        ?string $data = null,
        ?string $userName = null
    ): void {
        if ((null !== $userName || null !== $data) && false === $personalData) {
            $personalData = true;
        }

        $event = new ActivityLogEvent(
            Uuid::uuid4()->toString(),
            $userId,
            $userName,
            $action,
            $success,
            $errorDetails,
            $component,
            $entityId,
            $entityType,
            $data,
            $personalData,
            CarbonImmutable::now()->getTimestamp(),
            $tenantId
        );

        try {
            $this->messageBus->dispatch($event);
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf(
                    'An error occurred while logging activity. Error message: "%s".',
                    $e->getMessage()
                )
            );
        }
    }

    private function getDataToStore(
        Task $task,
        string $userId,
        ?DeliveryExecutionScoring $deliveryExecutionScoring,
        bool $isFinallyMarkedAsSuspiciousOfCheating,
        $isAdministrative = false): ?string
    {
        $data = [
            'deliveryExecutionId' => $task->getTaoDeliveryExecutionId(),
            'taskStatus' => $task->getStatus(),
            'note' => $task->getNote(),
            'isAdministrative' => $isAdministrative,
            'isAppeal' => $task->isAppeal(),
            'taskScores' => $task->getTaskScores(),
        ];

        if (null !== $deliveryExecutionScoring) {
            $isNotEnoughBasisForAssessment = $deliveryExecutionScoring->hasNotEnoughBasisForAssessment();
            $data['isFinallyMarkedAsSuspiciousOfCheating'] = $isFinallyMarkedAsSuspiciousOfCheating;
            $data['isSuspiciousOfCheating'] = $deliveryExecutionScoring->isSuspicious();
            $data['suspiciousNote'] = $deliveryExecutionScoring->getSuspiciousNote();
            $data['isNotEnoughBasisForAssessment'] = $isNotEnoughBasisForAssessment;
            $data['notEnoughBasisForAssessmentNote'] = $deliveryExecutionScoring->getNotEnoughBasisForAssessmentNote();
        }

        try {
            return json_encode($data, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
    }

    private function getDeliveryExecutionScoring(
        string $deliveryExecutionId,
        string $userId,
        bool $isAppeal
    ): ?DeliveryExecutionScoring
    {
        try {
            return $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId(
                $deliveryExecutionId,
                $userId,
                $isAppeal
            );
        } catch (DeliveryExecutionScoringNotFoundException $e) {
            return null;
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf(
                    'An error occurred while getting delivery execution scoring for taoDeliveryExecutionId `%s` and userId `%s`. Error message: "%s".',
                    $deliveryExecutionId,
                    $userId,
                    $e->getMessage()
                )
            );
            return null;
        }
    }

    private function isFinallyMarkedAsSuspiciousOfCheating(Task $currentTask, string $user, bool $isAdministrative, bool $isNotEnoughBasisForAssessment): bool
    {
        try {
            $tasksCollection = $this->taskRepository->getAssigneeTasksWithUserLti($currentTask, $user);
            $totalTasks = $tasksCollection->count();
            $totalTasksScored = $tasksCollection->getScored()->count();
            // if is not enough basis for assessment, then the user is allowed to submit the test or just checked if the items/test was submitted
            $isTestScored = $isNotEnoughBasisForAssessment || $totalTasks === $totalTasksScored;
            // if is administrative that mean that is the final decision or if two or more graders submitted the test as suspicious of cheating
            $isFinallyMarkedAsSuspicious = $isAdministrative || $this->deliveryExecutionScoringRepository->isFinallyMarkAsSuspiciousOfCheating($currentTask->getTaoDeliveryExecutionId(), $currentTask->isAppeal());

            return $isTestScored && $isFinallyMarkedAsSuspicious;
        } catch (\Throwable $e) {
            $this->logger->error(
                sprintf(
                    'An error occurred while checking if the task is finally marked as suspicious of cheating. Tao delivery execution id: "%s". User id: "%s". Error message: "%s".',
                    $currentTask->getTaoDeliveryExecutionId(),
                    $user,
                    $e->getMessage()
                )
            );
            return false;
        }
    }

    private function isActivityLogEnabled(string $tenantId): bool
    {
        return filter_var(
            $this->tenantConfigurationProvider->getFlag(
                $tenantId,
                TenantConfigurationProvider::PARAM_IS_ACTIVITY_LOG_ENABLED,
                false
            ),
            FILTER_VALIDATE_BOOLEAN
        );
    }
}
