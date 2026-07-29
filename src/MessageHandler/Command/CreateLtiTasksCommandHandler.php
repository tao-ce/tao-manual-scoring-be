<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\MessageHandler\Command;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\TestAttempt;
use App\Domain\Exception\EntityIdIsNotSetException;
use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\Message\Event\LtiTasksCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\TaskType;
use App\Repository\ItemAttemptRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Repository\TestAttemptRepository;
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
        private TestAttemptRepository $testAttemptRepository,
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

        //TODO: for now we support only one type at a time
        if (!empty($message->getTestAttemptIds())) {
            $this->logger->debug(
                sprintf(
                    '[T:%s] `%s` Tasks will be created from %d Test Attempts with IDs (%s)',
                    $message->getTenantId(),
                    $taskType->asString(),
                    count($message->getTestAttemptIds()),
                    implode(', ', $message->getTestAttemptIds()),
                )
            );

            $tasksCollection = $this->createTasksFromTestAttempts(
                $this->getTestAttempts($message->getTestAttemptIds(), $message->getTenantId()),
                $session,
                $taskType,
                $session->getDatum(self::DATA_SCORING_LIMIT)
            );

        } else {
            $this->logger->debug(
                sprintf(
                    '[T:%s] `%s` Tasks will be created from %d Item Attempts with IDs (%s)',
                    $message->getTenantId(),
                    $taskType->asString(),
                    count($message->getItemAttemptIds()),
                    implode(', ', $message->getItemAttemptIds()),
                )
            );

            $tasksCollection = $this->createTasksFromItemAttempts(
                $this->getItemAttempts($message->getItemAttemptIds(), $message->getTenantId()),
                $session,
                $taskType,
                $session->getDatum(self::DATA_SCORING_LIMIT)
            );

        }

        $this->saveTasks(
            $this->sortTasks($tasksCollection, $session)
        );

        $this->logger->debug(
            sprintf(
                '[T:%s] Task sorted and saved',
                $session->getTenantId(),
            )
        );

        $this->dispatchLtiTasksCreatedEvent($session->getId());
    }

    private function createTasksFromItemAttempts(ItemAttemptCollection $itemAttempts, SessionToken $session, TaskType $taskType, ?int $limit = null): TaskCollection
    {
        $tasksCollection = new TaskCollection();

        $totalCreatedUpdated = 0;
        $totalCreated = 0;

        $hasExistingTasks = $this->taskRepository->countAllByItemAttemptsAndUserIdAndTaskType(
            $itemAttempts,
            $session->getUserId(),
            $taskType
        ) > 0;

        //TODO: limit has to be applied to both test and item level together
        /** @var $itemAttempt ItemAttempt */
        foreach ($itemAttempts as $itemAttempt) {

            if ($limit > 0 && $totalCreatedUpdated >= $limit) {
                $this->logger->debug(
                    sprintf(
                        '[T:%s] Tasks limit of %s reached, finishing Tasks creation',
                        $session->getTenantId(),
                        $limit,
                    )
                );

                break;
            }

            if ($hasExistingTasks && $this->wereItemAttemptTasksCreatedBefore($itemAttempt, $session, $taskType)) {
                $totalCreatedUpdated += $this->reopenTasksForItemAttempt($session, $itemAttempt, $taskType, $tasksCollection);

                continue;
            }

            if($session->isReadOnly() && !$session->isAdministrative()) {
                continue;
            }

            $newTask = $this->createTaskForItemAttempt(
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
                '[T:%s] Task building process for ItemAttempts has been finished. %d New Tasks are created in total',
                $session->getTenantId(),
                $totalCreated
            )
        );

        return $tasksCollection;
    }

    private function createTasksFromTestAttempts(TestAttemptCollection $testAttempts, SessionToken $session, TaskType $taskType, ?int $limit = null): TaskCollection
    {
        $tasksCollection = new TaskCollection();

        $totalCreatedUpdated = 0;
        $totalCreated = 0;

        $hasExistingTasks = $this->taskRepository->countAllByTestAttemptsAndUserIdAndTaskType(
            $testAttempts,
            $session->getUserId(),
            $taskType
        ) > 0;

        //TODO: limit has to be applied to both test and item level together
        /** @var $testAttempt TestAttempt */
        foreach ($testAttempts as $testAttempt) {

            if ($limit > 0 && $totalCreatedUpdated >= $limit) {
                $this->logger->debug(
                    sprintf(
                        '[T:%s] Tasks limit of %s reached, finishing Tasks creation',
                        $session->getTenantId(),
                        $limit,
                    )
                );

                break;
            }

            if ($hasExistingTasks && $this->wereTestAttemptTasksCreatedBefore($testAttempt, $session, $taskType)) {
                $totalCreatedUpdated += $this->reopenTasksForTestAttempt($session, $testAttempt, $taskType, $tasksCollection);

                continue;
            }

            if($session->isReadOnly()) {
                continue;
            }

            $newTask = $this->createTaskForTestAttempt(
                $testAttempt,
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
                '[T:%s] Task building process for ItemAttempts has been finished. %d New Tasks are created in total',
                $session->getTenantId(),
                $totalCreated
            )
        );

        return $tasksCollection;
    }

    private function getItemAttempts(array $itemAttemptsIds, string $tenantId): ItemAttemptCollection
    {
        $itemAttempts   = $this->itemAttemptRepository->findAllByIds($itemAttemptsIds);

        if (count($itemAttempts) !== count($itemAttemptsIds)) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Unable to create tasks: Item attempts with IDs (%s) were not loaded from database',
                    $tenantId,
                    implode(', ', $itemAttemptsIds)
                )
            );

            throw new RuntimeException('Item attempts were not loaded');
        }

        return $itemAttempts;
    }

    private function getTestAttempts(array $testAttemptsIds, string $tenantId): TestAttemptCollection
    {
        $testAttempts = $this->testAttemptRepository->findAllByIds($testAttemptsIds);

        if (count($testAttempts) !== count($testAttemptsIds)) {
            $this->logger->info(
                sprintf(
                    '[T:%s] Unable to create tasks: Test attempts with IDs (%s) were not loaded from database',
                    $tenantId,
                    implode(', ', $testAttemptsIds)
                )
            );

            throw new RuntimeException('Test attempts were not loaded');
        }

        return $testAttempts;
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

        $totalUpdated = $this->reopenTasks(
            $this->getTasksForItemAttemptAndUserId($itemAttempt, $session, $taskType),
            $tasksCollection,
            $session
        );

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

    private function reopenTasksForTestAttempt(
        SessionToken $session,
        TestAttempt $testAttempt,
        TaskType $taskType,
        TaskCollection $tasksCollection
    ): int
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Tasks for Test Attempt with ID %s for user with ID %s and TaskType %s already exists, reassigning for Session ID %s',
                $session->getTenantId(),
                $testAttempt->getId()->asString(),
                $session->getUserId(),
                $taskType->asString(),
                $session->getId()->asString()
            )
        );

        $totalUpdated = $this->reopenTasks(
            $this->getTasksForTestAttemptAndUserId($testAttempt, $session, $taskType),
            $tasksCollection,
            $session
        );

        $this->logger->debug(
            sprintf(
                '[T:%s] Successfully updated %s existing tasks for Test Attempt ID %s with Session ID %s',
                $session->getTenantId(),
                $totalUpdated,
                $testAttempt->getId()->asString(),
                $session->getId()->asString()
            )
        );

        return $totalUpdated;
    }

    private function reopenTasks(TaskCollection $existingTasks, TaskCollection $currentTasks, SessionToken $session): int
    {
        $totalUpdated = 0;

        foreach($existingTasks->toArray() as $task) {
            $this->taskUpdater->updateReopenedTask($task, $session->getId(), !$session->isReadOnly());
            $currentTasks->add($task);
            $totalUpdated++;
        }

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

    private function createTaskForItemAttempt(ItemAttempt $itemAttempt, SessionToken $session, TaskType $taskType): ?Task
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
            $task = $this->taskCreator->createTaskForItemAttempt(
                $itemAttempt,
                $taskType,
                $session,
                false,
                false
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

    private function createTaskForTestAttempt(TestAttempt $testAttempt, SessionToken $session, TaskType $taskType): ?Task
    {
        $this->logger->debug(
            sprintf(
                '[T:%s] Building tasks from Test Attempt with ID %s for user with ID %s and TaskType %s',
                $session->getTenantId(),
                $testAttempt->getId()->asString(),
                $session->getUserId(),
                $taskType->asString()
            )
        );

        try {
            $task = $this->taskCreator->createTaskForTestAttempt(
                $testAttempt,
                $taskType,
                $session,
                false,
                false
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
                $testAttempt->getId()->asString()
            )
        );

        return $task;
    }

    private function wereItemAttemptTasksCreatedBefore(ItemAttempt $itemAttempt, SessionToken $sessionToken, TaskType $taskType): bool
    {
        return (bool) $this->taskRepository->countAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $sessionToken,
            $taskType
        );
    }

    private function wereTestAttemptTasksCreatedBefore(TestAttempt $testAttempt, SessionToken $sessionToken, TaskType $taskType): bool
    {
        return (bool) $this->taskRepository->countAllByTestAttemptAndUserIdAndTaskType(
            $testAttempt,
            $sessionToken,
            $taskType
        );
    }

    private function getTasksForItemAttemptAndUserId(ItemAttempt $itemAttempt, SessionToken $session, TaskType $taskType): TaskCollection
    {
        return $this->taskRepository->findAllByItemAttemptAndUserIdAndTaskType(
            $itemAttempt,
            $session,
            $taskType,
            $session->getDatum(self::DATA_UNSCORED_ONLY)
        );
    }

    private function getTasksForTestAttemptAndUserId(TestAttempt $testAttempt, SessionToken $session, TaskType $taskType): TaskCollection
    {
        return $this->taskRepository->findAllByTestAttemptAndUserIdAndTaskType(
            $testAttempt,
            $session,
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
        $newItemTasks = new TaskCollection();
        $newTestTasks = new TaskCollection();
        $existingTasks = new TaskCollection();

        /** @var Task $task */
        foreach ($taskCollection->getValues() as $task) {
            try {
                $task->getId();
                $existingTasks->add($task);
            } catch (EntityIdIsNotSetException) {
                if (null !== $task->getItemAttempt()) {
                    $newItemTasks->add($task);
                } elseif (null !== $task->getTestAttempt()) {
                    $newTestTasks->add($task);
                } else {
                    $existingTasks->add($task);
                }
            }
        }

        if ($newItemTasks->count() > 0) {
            $this->taskRepository->bulkInsertFromItemTasks($newItemTasks);
        }

        if ($newTestTasks->count() > 0) {
            $this->taskRepository->bulkInsertFromTestTasks($newTestTasks);
        }

        if ($existingTasks->count() > 0) {
            $this->taskRepository->flush();
        }
    }

    private function dispatchLtiTasksCreatedEvent(SessionTokenId $sessionTokenId): void
    {
        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent($sessionTokenId)
        );
    }
}
