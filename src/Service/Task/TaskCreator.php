<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Collection\TestAttemptCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\TestAttempt;
use App\Domain\Interface\OutcomeDeclarationsAwareEntityInterface;
use App\Domain\ValueObject\TaskType;
use App\Factory\TaskFactory;
use App\Factory\TaskScoreFactory;
use App\Repository\TaskRepository;
use Doctrine\ORM\ORMException;
use Psr\Log\LoggerInterface;

readonly class TaskCreator
{
    private const DATA_IS_REVIEW = 'isReview';
    public function __construct(
        private TaskFactory             $taskFactory,
        private TaskRepository          $taskRepository,
        private TaskScoreFactory        $taskScoreFactory,
        private LoggerInterface         $logger,
    ) { }

    /** @throws ORMException */
    public function createTaskForItemAttempt(
        ItemAttempt $itemAttempt,
        TaskType $taskType,
        SessionToken $session,
        bool $save = true,
        bool $persist = true
    ): Task
    {
        $task = $this->taskFactory->createFromItemAttempt($itemAttempt, $taskType, $session);
        $this->addScoresToTask($itemAttempt->getItem(), $task);
        if ($persist) {
            $this->taskRepository->persist($task);
        }
        if($save) {
            $this->taskRepository->flush();
        }
        $this->logger->debug(
            sprintf(
                '[T:%s] Task from Item Attempt with ID %s (assigned to user "%s") is successfully created',
                $itemAttempt->getItem()->getTenantId(),
                $itemAttempt->getId()->asString(),
                $session->getUserId()
            )
        );

        return $task;
    }


    /** @throws ORMException */
    public function createTaskForTestAttempt(
        TestAttempt $testAttempt,
        TaskType $taskType,
        SessionToken $session,
        bool $save = true,
        bool $persist = true
    ): Task
    {
        $task = $this->taskFactory->createFromTestAttempt($testAttempt, $taskType, $session);
        $this->addScoresToTask($testAttempt->getTest(), $task);
        if ($persist) {
            $this->taskRepository->persist($task);
        }
        if($save) {
            $this->taskRepository->flush();
        }

        $this->logger->debug(
            sprintf(
                '[T:%s] Task from Item Attempt with ID %s (assigned to user "%s") is successfully created',
                $testAttempt->getTest()->getTenantId(),
                $testAttempt->getId()->asString(),
                $session->getUserId()
            )
        );

        return $task;
    }

    /** @throws ORMException */
    public function createTasksFromItemAttempts(
        ItemAttemptCollection $itemAttempts,
        SessionToken $session,
        array $cancelledTasks
    ): TaskCollection {

        $taskCollection = new TaskCollection();

        $taskType = $this->evaluateTaskType($session);

        foreach($itemAttempts->toArray() as $itemAttempt) {

            $taskCollection->add(
                $this->createTaskForItemAttempt($itemAttempt, $taskType, $session, false)
            );

            if(count($cancelledTasks) <= $taskCollection->count()) {

                $this->logger->debug(
                    sprintf(
                        '[T:%s] Tasks creation from cancelled tasks terminated due to limit reached',
                        $itemAttempt->getItem()->getTenantId()
                    )
                );

                break;
            }
        }

        $this->taskRepository->flush();

        return $taskCollection;
    }

    /** @throws ORMException */
    public function createTasksFromTestAttempts(
        TestAttemptCollection $testAttempts,
        SessionToken $session,
        array $cancelledTasks
    ): TaskCollection {

        $taskCollection = new TaskCollection();

        $taskType = $this->evaluateTaskType($session);

        foreach($testAttempts->toArray() as $testAttempt) {

            $taskCollection->add(
                $this->createTaskForTestAttempt($testAttempt, $taskType, $session, false)
            );

            if(count($cancelledTasks) <= $taskCollection->count()) {

                $this->logger->debug(
                    sprintf(
                        '[T:%s] Tasks creation from cancelled tasks terminated due to limit reached',
                        $testAttempt->getTest()->getTenantId()
                    )
                );

                break;
            }
        }

        $this->taskRepository->flush();

        return $taskCollection;
    }

    /** @throws ORMException */
    private function addScoresToTask(OutcomeDeclarationsAwareEntityInterface $entity, Task $task): void
    {
        $outcomeDeclarations = $entity->getOutcomeDeclarations();

        foreach ($outcomeDeclarations as $outcomeDeclaration) {
            $taskScore = $this->taskScoreFactory->create($outcomeDeclaration);
            $task->getTaskScores()->add($taskScore);

            $this->logger->debug(
                sprintf(
                    '[T:%s] Task score with identifier %s has been added to the task',
                    $entity->getTenantId(),
                    $outcomeDeclaration->getQtiIdentifier()
                )
            );
        }
    }

    private function evaluateTaskType(SessionToken $sessionToken): TaskType
    {
        return $sessionToken->getDatum(self::DATA_IS_REVIEW) ? TaskType::review() : TaskType::scoring();
    }
}
