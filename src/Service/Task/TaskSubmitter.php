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
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\SessionTokenRepository;
use App\Service\TaskSubmission\TaskSubmissionCreator;
use OAT\Library\GraderMessengerBridge\Context\Exception\ContextInvalidArgumentException;
use App\Gateway\Context\ScoreContextCollectionFactory;
use App\Repository\TaskRepository;
use App\Service\Task\Exception\TaskSubmitterException;
use Carbon\Carbon;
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
    public function submitTasksOfUserLti(User $user, string $taskType, string $tenantId): TaskCollection
    {
        $tasks = $this->taskRepository->findAllToBeSubmittedUserLti($user, $taskType, $tenantId);
        $this->submitTasks($tasks, $tenantId, $user->getUsername());

        return $tasks;
    }

    /**
     * @throws TaskSubmitterException
     */
    public function submitTasksByDeliveryExecutionId (string $deliveryExecutionId, ?string $taskType = null): void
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
                $itemAttemptsForReviewTasks[] = $task->getItemAttemptId() ?? $task->getTestAttemptId();
            }
        }

        return $tasks->filter(function (Task $task) use ($itemAttemptsForReviewTasks) {
            return
                $task->isReview() ||
                ($task->isScoring() && !in_array( $task->getItemAttemptId() ?? $task->getTestAttemptId(), $itemAttemptsForReviewTasks));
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
        $deliveryExecutionScoringMap = $this->preloadDeliveryExecutionScoringMap($groupedTasks, $userId);
        $sessionToken = $this->getSessionTokenByUserIdAndTenantId($tenantId, $userId);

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
            $deliveryExecutionScoring = $this->getDeliveryExecutionScoring(
                $deliveryExecutionScoringMap,
                $deliveryExecutionId,
                $task->isAppeal()
            );

            $hasNotEnoughBasisForAssessment = $deliveryExecutionScoring?->hasNotEnoughBasisForAssessment() ?? false;

            $scoreContextCollection = $this->scoreContextCollectionFactory->create(
                $deliveryExecutionTasks,
                $hasNotEnoughBasisForAssessment
            );

            try {
                $this->messageBus->dispatch(
                    new SendScoresCommand(
                        $tenantId,
                        $userId,
                        $task->getType()->asString(),
                        $task->getTaoDeliveryId(),
                        $deliveryExecutionId,
                        $task->getAttempt(),
                        $scoreContextCollection->jsonSerialize(),
                        Carbon::instance($task->getCreatedAt()),
                        $task->isReview(),
                        $deliveryExecutionScoring?->isSuspicious() ?? false,
                        $hasNotEnoughBasisForAssessment,
                        $sessionToken?->isAppeal() ?? false,
                        $sessionToken?->getScoringStrategy(),
                        $sessionToken?->getScoringStrategySettings(),
                        $deliveryExecutionScoring?->getSuspiciousNote(),
                        $deliveryExecutionScoring?->getNotEnoughBasisForAssessmentNote(),
                        $sessionToken?->isAdministrative() ?? false,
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

        /* @var Task $task */
        foreach ($tasks->getValues() as $task) {

            $deliveryExecutionId = $task->getTaoDeliveryExecutionId();

            if (!$deliveryExecutionId) {
                continue;
            }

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

    private function getDeliveryExecutionScoring(
        array $deliveryExecutionScoringMap,
        string $taoDeliveryExecutionId,
        bool $appeal
    ): ?DeliveryExecutionScoring {
        $mapKey = $appeal ? 'appeal' : 'normal';
        return $deliveryExecutionScoringMap[$mapKey][$taoDeliveryExecutionId] ?? null;
    }

    /**
     * @return array<string, array<string, DeliveryExecutionScoring>>
     */
    private function preloadDeliveryExecutionScoringMap(array $groupedTasks, string $userId): array
    {
        $idsByAppeal = [
            'normal' => [],
            'appeal' => [],
        ];

        foreach ($groupedTasks as $deliveryExecutionId => $deliveryExecutionTasks) {
            $task = $deliveryExecutionTasks->first();
            $mapKey = $task->isAppeal() ? 'appeal' : 'normal';
            $idsByAppeal[$mapKey][] = $deliveryExecutionId;
        }

        $map = [
            'normal' => [],
            'appeal' => [],
        ];

        foreach (['normal' => false, 'appeal' => true] as $mapKey => $appeal) {
            if (empty($idsByAppeal[$mapKey])) {
                continue;
            }

            $scorings = $this->deliveryExecutionScoringRepository
                ->findByTaoDeliveryExecutionIdsAndUserId($idsByAppeal[$mapKey], $userId, $appeal);

            foreach ($scorings as $scoring) {
                $map[$mapKey][$scoring->getTaoDeliveryExecutionId()] = $scoring;
            }
        }

        return $map;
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
