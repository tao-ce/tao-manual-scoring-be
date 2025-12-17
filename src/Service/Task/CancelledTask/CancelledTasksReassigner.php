<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\CancelledTask;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Factory\CancelledTaskResponseFactory;
use App\Lti\Service\LtiTasksCreator;
use App\Repository\ItemAttemptRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Response\CancelledTaskResponse;
use App\Service\Task\Exception\CancelledTasksReassignerException;
use App\Service\Task\TaskCreator;
use App\Service\Task\TaskSorter;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMException;
use DomainException;
use Psr\Log\LoggerInterface;
use Throwable;

readonly class CancelledTasksReassigner
{
    public function __construct(
        private TaskRepository               $taskRepository,
        private ItemAttemptRepository        $itemAttemptRepository,
        private TaskCreator                  $taskCreator,
        private EntityManagerInterface       $em,
        private CancelledTaskResponseFactory $cancelledTaskResponseFactory,
        private SessionTokenRepository       $sessionTokenRepository,
        private TaskSorter                   $taskSorter,
        private LoggerInterface              $logger
    ) { }

    /**
     * @throws CancelledTasksReassignerException
     */
    public function reassignCancelledTasksFromCancelledTask(Task $task): CancelledTaskResponse
    {
        $this->logger->info(sprintf('Reassigning from cancelled task: %s', $task->getId()->asString()));

        try {
            $this->em->beginTransaction();

            $cancelledTaskResponse = $this->reassignCancelledTasksFromTask($task);

            if(null === $cancelledTaskResponse) {
                throw new DomainException(sprintf(
                        'New tasks not created for cancelled Task id %s',
                        $task->getId()->asString())
                );
            }

            if(!$cancelledTaskResponse->getRedirectTask()) {
                throw new DomainException(sprintf(
                        'Redirect task not created for requested Task id %s',
                        $task->getId()->asString())
                );
            }

            $this->em->commit();
            $this->logger->info('Tasks reassigned successfully');

            return $cancelledTaskResponse;
        } catch(Throwable $e) {
            $this->em->rollback();
            $this->logger->error('Tasks reassigment error');

            throw CancelledTasksReassignerException::fromReassigmentError($e->getMessage());
        }
    }

    /**
     * @throws CancelledTasksReassignerException
     */
    public function reassignCancelledTasksFromAnyTask(Task $task): ?CancelledTaskResponse
    {
        $this->logger->info(sprintf('Reassigning from any task: %s', $task->getId()->asString()));

        try {
            $this->em->beginTransaction();

            $cancelledTaskResponse = $this->reassignCancelledTasksFromTask($task);

            if(null === $cancelledTaskResponse) {
                $this->em->rollback();

                return null;
            }

            if(!$cancelledTaskResponse->getRedirectTask()) {
                $cancelledTaskResponse->setRedirectTask($task);
            }

            $this->em->commit();
            $this->logger->info('Tasks reassigned successfully');

            return $cancelledTaskResponse;
        } catch(Throwable $e) {
            $this->em->rollback();
            $this->logger->error('Tasks reassigment error');

            throw CancelledTasksReassignerException::fromReassigmentError($e->getMessage());
        }
    }

    /**
     * @throws ORMException
     */
    private function reassignCancelledTasksFromTask(Task $task): ?CancelledTaskResponse {

        $sessionId              = $task->getSessionTokenId();
        if (null === $sessionId) {
            throw new DomainException(sprintf(
                'Session Token ID is not set for Task id %s',
                $task->getId()->asString())
            );
        }
        $sessionToken           = $this->sessionTokenRepository->findById(new SessionTokenId($sessionId));
        $userId                 = $task->getUserId();
        $tenantId               = $task->getItemAttempt()->getItem()->getTenantId();

        $cancelledTasks = $this->taskRepository->findCancelledByUserAndSession($userId, $sessionId);

        $this->logger->info(
            sprintf(
                'Identified %s cancelled Tasks to reassign for User ID %s and Session ID %s',
                count($cancelledTasks),
                $userId,
                $sessionId
            )
        );

        if(empty($cancelledTasks)) {
            return null;
        }

        $deliveryExecutionIds = $this->extractDeliveryExecutionIdsFromTasks($cancelledTasks);
        $this->invalidateCancelledTasks($cancelledTasks);

        $scoringCategory = $sessionToken->getDatum(LtiTasksCreator::DATA_SCORING_CATEGORY);

        $currentItemAttempts = $this->itemAttemptRepository->findAllByTaoDeliveryExecutionIdsAndTenant($deliveryExecutionIds, $tenantId, $scoringCategory);
        $this->taskCreator->createTasksFromItemAttempts($currentItemAttempts, $sessionToken, $cancelledTasks);

        $allTasks = $this->taskRepository->findBy(
            ['sessionTokenId' => $sessionToken->getId()->asString()],
        );

        $allTasks = $this->resortAllTasks($allTasks, $sessionToken);

        $firstTask = $allTasks->first();

        foreach ($allTasks->toArray() as $task) {
            if ($firstTask->getOrderNumber() > $task->getOrderNumber()) {
                $firstTask = $task;
            }
        }

        return $this->cancelledTaskResponseFactory->createResponse($cancelledTasks, $firstTask);
    }

    private function extractDeliveryExecutionIdsFromTasks(array $tasks): array
    {
        $deliveryExecutionIds = [];

        foreach ($tasks as $task) {
            if (!in_array($task->getItemAttempt()->getTaoDeliveryExecutionId(), $deliveryExecutionIds)) {
                $deliveryExecutionIds[] = $task->getItemAttempt()->getTaoDeliveryExecutionId();
            }
        }

        return $deliveryExecutionIds;
    }

    private function invalidateCancelledTasks(array $cancelledTasks): void
    {
        foreach($cancelledTasks as $cancelledTask) {

            $this->logger->info(sprintf('Invalidating cancelled Task with id %s', $cancelledTask->getId()->asString()));

            $cancelledTask
                ->setSessionTokenId(null)
                ->setScoredAt(null)
                ->setOrderNumber(0);

            $this->taskRepository->persist($cancelledTask);
        }

        $this->taskRepository->flush();
    }

    private function resortAllTasks(array $tasks, SessionToken $sessionToken): TaskCollection
    {
        $taskCollection = new TaskCollection($tasks);
        $this->taskSorter->sortCollection($taskCollection, $sessionToken);

        array_walk($tasks, function (Task $task) {
            $this->taskRepository->persist($task);
        });

        $this->taskRepository->flush();

        return $taskCollection;
    }
}
