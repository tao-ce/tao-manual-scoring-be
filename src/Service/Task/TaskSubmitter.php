<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\User;
use App\Domain\Entity\Task;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\SessionTokenRepository;
use App\Service\TaskSubmission\TaskSubmissionCreator;
use OAT\Library\GraderMessengerBridge\Context\Exception\ContextInvalidArgumentException;
use App\Gateway\Context\ScoreContextCollectionFactory;
use App\Repository\TaskRepository;
use App\Service\Task\Exception\TaskSubmitterException;
use OAT\Library\GraderMessengerBridge\Message\Command\SendScoresCommand;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

readonly class TaskSubmitter
{
    public function __construct(
        private TaskRepository $taskRepository,
        private TaskStatusUpdater $taskStatusUpdater,
        private ScoreContextCollectionFactory $scoreContextCollectionFactory,
        private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepository,
        private MessageBusInterface $messageBus,
        private TaskCollectionGetter $taskCollectionGetter,
        private TaskSubmissionCreator $taskSubmissionCreator,
        private LoggerInterface $logger,
        private SessionTokenRepository $sessionTokenRepository
    ) { }

    /**
     * @throws TaskSubmitterException
     */
    public function submitTasksOfUserLti(User $user, string $taskType, string $tenantId): void
    {
        $tasks = $this->taskRepository->findAllToBeSubmittedUserLti($user, $taskType, $tenantId);
        $this->submitTasks($tasks, $tenantId, $user->getUsername());
    }

    /**
     * @throws TaskSubmitterException
     */
    public function submitTasksByDeliveryExecutionId (string $deliveryExecutionId, string $taskType = null): void
    {
        $tasks = $this->taskRepository->findAllToBeSubmittedByDeliveryExecutionId($deliveryExecutionId, $taskType);

        if (!$taskType) {
            $tasks = $this->filterScoringTasks($tasks);
        }

        if (0 === $tasks->count()) {
            throw TaskSubmitterException::noTasksToBeSubmitted();
        }

        $groupedTasks = $this->groupByUserId($tasks);

        foreach ($groupedTasks as $userId => $userTasks) {
            $this->submitTasks(
                $userTasks,
                $userTasks->first()->getItem()->getTenantId(),
                $userId
            );
        }
    }

    private function filterScoringTasks(TaskCollection $tasks): TaskCollection
    {
        $itemAttemptsForReviewTasks = [];

        /* @var Task $task */
        foreach($tasks as $task) {
            if ($task->isReview()) {
                $itemAttemptsForReviewTasks[] = $task->getItemAttempt()->getId();
            }
        }

        return $tasks->filter(function (Task $task) use ($itemAttemptsForReviewTasks) {
            return
                $task->isReview() ||
                ($task->isScoring() && !in_array($task->getItemAttempt()->getId(), $itemAttemptsForReviewTasks));
        });
    }

    /**
     * @throws TaskSubmitterException
     */
    private function submitTasks(TaskCollection $tasks, string $tenantId, string $userId): void
    {
        if (0 === $tasks->count()) {
            throw TaskSubmitterException::noTasksToBeSubmitted();
        }

        $this->taskStatusUpdater->updateStatusSubmitting(...$tasks->getValues());

        $this->submitScores($tenantId, $tasks, $userId);

        $this->logger->info(
            sprintf(
                '[T:%s] Results of scoring %d tasks were successfully sent to the scoring service',
                $tenantId,
                count($tasks)
            )
        );

        $this->taskStatusUpdater->updateStatusSubmitted(...$tasks->getValues());

        $this->logger->info(
            sprintf(
                '[T:%s] Tasks statuses updated',
                $tenantId
            )
        );

        $this->taskSubmissionCreator->createTasksSubmissionsFromTasks($tasks);
    }

    private function submitScores(string $tenantId, TaskCollection $tasks, string $userId): void
    {
        $submittableTasks = $this->taskCollectionGetter->getSubmittableTasks($tasks);
        $groupedTasks = $this->groupByDeliveryExecutionId($submittableTasks);

        /* @var $deliveryExecutionTasks TaskCollection */
        foreach ($groupedTasks as $deliveryExecutionId => $deliveryExecutionTasks) {

            $this->logger->info(
                sprintf(
                    '[T:%s] Submitting %s tasks of deliveryExecutionId %s',
                    $tenantId,
                    $deliveryExecutionTasks->count(),
                    $deliveryExecutionId
                )
            );

            /* @var Task $task */
            $task = $deliveryExecutionTasks->first();
            $deliveryExecutionScoring = $this->getDeliveryExecutionScoring($deliveryExecutionId, $userId);

            try {
                $sessionToken = $this->getSessionTokenByUserIdAndTenantId($tenantId, $userId);;
                $this->messageBus->dispatch(
                    new SendScoresCommand(
                        $tenantId,
                        $userId,
                        $task->getType()->asString(),
                        $task->getItemAttempt()->getItem()->getTaoDeliveryId(),
                        $deliveryExecutionId,
                        $task->getItemAttempt()->getAttempt(),
                        $this->scoreContextCollectionFactory->create($deliveryExecutionTasks)->jsonSerialize(),
                        suspicious: $deliveryExecutionScoring?->isSuspicious() ?? false,
                        scoringStrategy: $sessionToken?->getScoringStrategy(),
                        scoringStrategySettings: $sessionToken?->getScoringStrategySettings(),
                        suspiciousNote: $deliveryExecutionScoring?->getSuspiciousNote(),
                    )
                );

            } catch (ContextInvalidArgumentException $exception) {
                $this->logger->info(sprintf('[T:%s] No submittable scores were found. Reverting task statuses. %s', $tenantId, $exception->getMessage()));
            } catch (Throwable $throwable) {
                $this->logger->info(sprintf('[T:%s] Cannot submit scores. Reverting task statuses. %s', $tenantId, $throwable->getMessage()));
            } finally {
                //TODO: is it useful at all without rethrown error?
                $this->taskStatusUpdater->updateStatusScored(...$tasks->getValues());
            }
        }
    }

    private function groupByDeliveryExecutionId(TaskCollection $tasks): array
    {
        $groupedTasks = [];

        foreach ($tasks->getValues() as $task) {

            $deliveryExecutionId = $task->getItemAttempt()->getTaoDeliveryExecutionId();

            if (!isset($groupedTasks[$deliveryExecutionId])) {
                $groupedTasks[$deliveryExecutionId] = new TaskCollection();
            }

            $groupedTasks[$deliveryExecutionId]->add($task);
        }

        return $groupedTasks;
    }

    private function groupByUserId(TaskCollection $tasks): array
    {
        $groupedTasks = [];

        foreach ($tasks->getValues() as $task) {

            $userId = $task->getUserId();

            if (!isset($groupedTasks[$userId])) {
                $groupedTasks[$userId] = new TaskCollection();
            }

            $groupedTasks[$userId]->add($task);
        }

        return $groupedTasks;
    }

    private function getDeliveryExecutionScoring(string $taoDeliveryExecutionId, string $userId): ?DeliveryExecutionScoring
    {
        try {
            return $this->deliveryExecutionScoringRepository->findByTaoDeliveryExecutionIdAndUserId(
                $taoDeliveryExecutionId,
                $userId
            );
        } catch (DeliveryExecutionScoringNotFoundException $exception) {
            return null;
        }
    }

    private function getSessionTokenByUserIdAndTenantId(string $tenantId, string $userId): ?SessionToken
    {
        try {
            return $this->sessionTokenRepository->findSessionTokenByUserIdAndTenantId($userId, $tenantId);
        } catch (Throwable $throwable) {
            $this->logger->info(sprintf("[T:%s] Session Token weren't found. %s", $tenantId, $throwable->getMessage()));
            return null;
        }
    }
}
