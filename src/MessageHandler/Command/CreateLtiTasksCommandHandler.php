<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\Message\Event\LtiTasksCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Service\Task\TaskCreator;
use App\Service\Task\TaskSorter;
use App\Service\Task\TaskUpdater;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

readonly class CreateLtiTasksCommandHandler extends AbstractCommandHandler
{

    private const DATA_UNSCORED_ONLY = 'unscoredOnly';
    private const DATA_SCORING_LIMIT = 'scoringLimit';
    public function __construct(
        private SessionTokenRepository $sessionTokenRepository,
        private ItemAttemptRepository  $itemAttemptRepository,
        private TaskRepository         $taskRepository,
        private TaskCreator            $taskCreator,
        private TaskUpdater            $taskUpdater,
        private TaskSorter             $taskSorter,
        private MessageBusInterface    $messageBus,
        Connection                     $connection,
        LoggerInterface                $logger,
    ) {
        parent::__construct($connection, $logger);
    }

    /**
     * @param CreateLtiTasksCommand $message
     */
    protected function handleMessage($message): void
    {
        $session            = $this->getSessionToken($message->getSessionId());
        $taskType           = $message->isReview() ? TaskType::review() : TaskType::scoring();
        $itemAttemptsIds    = $message->getItemAttemptIds();
        $tenantId           = $session->getTenantId();

        $attemptsCount  = count($itemAttemptsIds);
        $itemAttempts   = $this->itemAttemptRepository->findAllBydIds($itemAttemptsIds);

        if (count($itemAttempts) !== $attemptsCount) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Unable to create tasks: Item attempts with IDs (%s) were not loaded from database',
                    $tenantId,
                    implode(', ', $itemAttemptsIds)
                )
            );

            throw new RuntimeException('Item attempts were not loaded');
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] `%s` Tasks will be created from %d Item Attempts with IDs (%s)',
                $tenantId,
                $taskType->asString(),
                $attemptsCount,
                implode(', ', $itemAttemptsIds),
            )
        );

        $tasksCollection = new TaskCollection();

        $totalCreatedUpdated = 0;
        $totalCreated = 0;


        $scoringLimit = $session->getDatum(self::DATA_SCORING_LIMIT);

        /** @var $itemAttempt ItemAttempt */
        foreach ($itemAttempts as $itemAttempt) {

            if ($scoringLimit > 0 && $totalCreatedUpdated >= $scoringLimit) {
                $this->logger->debug(
                    sprintf(
                        '[T:%s] Tasks limit of %s reached, finishing Tasks creation',
                        $session->getTenantId(),
                        $scoringLimit,
                    )
                );

                break;
            }

            if ($this->wereTasksCreatedBefore($itemAttempt, $session->getUserId(), $taskType)) {
                $totalCreatedUpdated += $this->reopenTasksForItemAttempt($session, $itemAttempt, $taskType, $tasksCollection);

                continue;
            }

            $newTask = $this->createTask(
                $itemAttempt,
                $session,
                $taskType
            );

            if (null !== $newTask) {
                $tasksCollection->add($newTask);
                $totalCreated++;
                $totalCreatedUpdated++;
            }
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] Task building process has been finished. %d New Tasks are created in total',
                $tenantId,
                $totalCreated
            )
        );

        $this->saveTasks(
            $this->sortTasks($tasksCollection, $session)
        );

        $this->logger->debug(
            sprintf(
                '[T:%s] Task sorted and saved',
                $tenantId,
            )
        );

        $this->dispatchLtiTasksCreatedEvent($session->getId());
    }

    private function reopenTasksForItemAttempt(
        SessionToken $session,
        ItemAttempt $itemAttempt,
        TaskType $taskType,
        TaskCollection $tasksCollection
    ): int
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Tasks for Item Attempt with ID %s for user with ID %s and TaskType %s already exists, reassigning for Session ID %s',
                $session->getTenantId(),
                $itemAttempt->getId()->asString(),
                $session->getUserId(),
                $taskType->asString(),
                $session->getId()->asString()
            )
        );

        $tasks = $this->getTasksForItemAttemptAndUserId($itemAttempt, $session, $taskType);

        $totalUpdated = 0;

        foreach($tasks->toArray() as $task) {
            $this->taskUpdater->updateReopenedTask($task, $session->getId());
            $tasksCollection->add($task);
            $totalUpdated++;
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] Successfully updated %s existing tasks for Item Attempt ID %s with Session ID %s',
                $session->getTenantId(),
                $totalUpdated,
                $itemAttempt->getId()->asString(),
                $session->getId()->asString()
            )
        );

        return $totalUpdated;
    }

    /** @throws UnrecoverableMessageHandlingException */
    private function getSessionToken(SessionTokenId $sessionTokenId): SessionToken
    {
        try {
            return $this->sessionTokenRepository->findById($sessionTokenId);
        } catch (SessionTokenNotFoundException $exception) {
            $this->logger->error($exception->getMessage());

            throw new UnrecoverableMessageHandlingException();
        }
    }

    private function createTask(ItemAttempt $itemAttempt, SessionToken $session, TaskType $taskType): ?Task
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Building tasks from Item Attempt with ID %s for user with ID %s and TaskType %s',
                $session->getTenantId(),
                $itemAttempt->getId()->asString(),
                $session->getUserId(),
                $taskType->asString()
            )
        );

        try {
            $task = $this->taskCreator->createTask(
                $itemAttempt,
                $taskType,
                $session->getUserId(),
                $session->getId()->asString()
            );
        } catch (Throwable $exception) {
            $this->logger->warning(
                sprintf(
                    '[T:%s] Unable to create tasks: %s',
                    $session->getTenantId(),
                    $exception->getMessage()
                )
            );

            return null;
         }

        $this->logger->debug(
            sprintf(
                '[T:%s] Task was built from Item Attempt with ID %s',
                $session->getTenantId(),
                $itemAttempt->getId()->asString()
            )
        );

        return $task;
    }

    private function wereTasksCreatedBefore(ItemAttempt $itemAttempt, string $userId, TaskType $taskType): bool
    {
        return (bool) $this->taskRepository->countAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $userId,
            $taskType
        );
    }

    private function getTasksForItemAttemptAndUserId(ItemAttempt $itemAttempt, SessionToken $session, TaskType $taskType): TaskCollection
    {
        return $this->taskRepository->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $session->getUserId(),
            $taskType,
            $session->getDatum(self::DATA_UNSCORED_ONLY)
        );
    }

    private function sortTasks(TaskCollection $taskCollection, SessionToken $sessionToken): TaskCollection
    {
        return $this->taskSorter->sortCollection(
            $taskCollection,
            $sessionToken
        );
    }

    private function saveTasks(TaskCollection $taskCollection): void
    {
        /** @var Task $task */
        foreach ($taskCollection->getValues() as $task) {
            $this->taskRepository->persist($task);
        }

        $this->taskRepository->flush();
    }

    private function dispatchLtiTasksCreatedEvent(SessionTokenId $sessionTokenId): void
    {
        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent($sessionTokenId)
        );
    }
}
