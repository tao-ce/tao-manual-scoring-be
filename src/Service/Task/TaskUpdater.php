<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task;

use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Repository\TaskRepository;
use Carbon\Carbon;
use Exception;
use Psr\Log\LoggerInterface;

class TaskUpdater
{
    private TaskRepository $taskRepository;

    private LoggerInterface $logger;

    public function __construct(TaskRepository $taskRepository, LoggerInterface $logger)
    {
        $this->taskRepository = $taskRepository;
        $this->logger = $logger;
    }

    public function updateReopenedTask(Task $task, SessionTokenId $sessionTokenId): void
    {
        $task->setSessionTokenId($sessionTokenId->asString());

        if (Task::STATUS_SUBMITTED === $task->getStatus()) {
            $task->setStatus(Task::STATUS_SCORED);
        }

        $this->taskRepository->persist($task);
        $this->taskRepository->flush();
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    public function updateTaskWithValues(
        Task $task,
        ?string $note,
        ?bool $bookmarked,
        ?array $highlights,
        ?array $outcomeDeclarations
    ): void {
        try {
            $this->taskRepository->beginTransaction();

            $task->setNote($note);

            if (null !== $bookmarked) {
                $task->setBookmarked($bookmarked);
            }

            if (null !== $highlights) {
                $task->setHighlights($highlights);
            }

            if ($outcomeDeclarations) {
                $this->updateOutcomeDeclarations($outcomeDeclarations, $task);
            }

            $this->taskRepository->flush();
            $this->taskRepository->commit();
        } catch (Exception $exception) {
            $this->logger->error(
                sprintf(
                    'An error occurred while updating task with values, task id "%s". Error message: "%s".',
                    $task->getId()->asString(),
                    $exception->getMessage()
                )
            );

            $this->taskRepository->rollback();

            throw $exception;
        }
    }

    private function updateOutcomeDeclarations(array $updatedOutcomeDeclarations, Task $task): void
    {
        $taskScores = $task->getTaskScores();
        $newTaskScores = new TaskScoreCollection();

        /** @var TaskScore $taskScore */
        foreach ($taskScores as $taskScore) {
            $outcomeDeclaration = $taskScore->getOutcomeDeclaration();

            $key = sprintf(
                '%s-%s-%s',
                $taskScore->getId(),
                $outcomeDeclaration->getId(),
                $outcomeDeclaration->getQtiIdentifier()
            );

            if (!array_key_exists($key, $updatedOutcomeDeclarations)) {
                $newTaskScores->add($taskScore);
                continue;
            }

            $taskScore->setValue($updatedOutcomeDeclarations[$key]);
            $newTaskScores->add($taskScore);
        }

        $task->setTaskScores($newTaskScores);

        if ($task->areAllOutcomeDeclarationScored()) {
            $task->setStatus(Task::STATUS_SCORED);
        } else {
            $task->setStatus(Task::STATUS_UNSCORED);
        }

        $task
            ->setScoredAt(Carbon::now())
            ->setSubmittedAt(null)
        ;
    }
}
