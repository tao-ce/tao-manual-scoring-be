<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\ValueObject\TaskType;
use App\Factory\TaskScoreFactory;
use Carbon\Carbon;
use Random\RandomException;
use ReflectionException;

class TaskCreator extends AbstractEntityCreator
{
    private const STATUS_UNSCORED = 'unscored';
    private const STATUS_SCORED = 'scored';
    private const STATUS_SUBMITTED = 'submitted';

    private static $taskCounter = 0;
    private ?User $targetUser = null;
    private ?string $sessionTokenId = null;

    public function setTargetUser(?User $user): self
    {
        $this->targetUser = $user;
        return $this;
    }

    public function getTargetUser(): ?User
    {
        return $this->targetUser;
    }

    public function setSessionTokenId(?string $sessionTokenId): self
    {
        $this->sessionTokenId = $sessionTokenId;
        return $this;
    }

    public function getSessionTokenId(): ?string
    {
        return $this->sessionTokenId;
    }

    /**
     * @throws ReflectionException
     */
    public function createTasks(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        string $type,
        string $status = self::STATUS_UNSCORED,
        ?string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        for ($i = 0, $createdTasks = []; $i < $numTasksToCreate; ++$i) {
            $createdTasks[] = $this->createTaskEntity(
                $itemAttempt,
                $type,
                $status,
                $note,
                $isBookmarked,
                $withHighlights
            );
        }

        $this->entityManager->flush();

        return $createdTasks;
    }

    /**
     * @return Task[]
     * @throws ReflectionException
     */
    public function createScoringTasks(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        string $status = self::STATUS_UNSCORED,
        ?string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        return $this->createTasks(
            $numTasksToCreate,
            $itemAttempt,
            'scoring',
            $status,
            $note,
            $isBookmarked,
            $withHighlights
        );
    }

    /**
     * @return Task[]
     * @throws ReflectionException
     */
    public function createReviewTasks(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        string $status = self::STATUS_UNSCORED,
        ?string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        return $this->createTasks(
            $numTasksToCreate,
            $itemAttempt,
            'review',
            $status,
            $note,
            $isBookmarked,
            $withHighlights
        );
    }

    /**
     * @throws ReflectionException
     */
    public function createTask(
        ItemAttempt $itemAttempt,
        string $type,
        string $status = self::STATUS_UNSCORED,
        ?string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): Task {
        $task = $this->createTaskEntity(
            $itemAttempt,
            $type,
            $status,
            $note,
            $isBookmarked,
            $withHighlights
        );

        $this->entityManager->flush();

        return $task;
    }

    /**
     * Creates tasks in amount from 1 up to 10 pcs.
     *
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoringTasks(
        ItemAttempt $itemAttempt,
        string $status = self::STATUS_UNSCORED,
        bool $isBookmarked = false
    ): array {
        return $this->createTasks(random_int(1, 10), $itemAttempt, 'scoring', $status, null, $isBookmarked);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfReviewTasks(
        ItemAttempt $itemAttempt,
        string $status = self::STATUS_UNSCORED,
        bool $isBookmarked = false
    ): array {
        return $this->createTasks(random_int(1, 10), $itemAttempt, 'review', $status, null, $isBookmarked);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfUnscoredScoringTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfBookmarkedScoredScoringTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfUnscoredReviewTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredScoringTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, self::STATUS_SCORED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredScoringBookmarkedTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredReviewTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, self::STATUS_SCORED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredReviewBookmarkedTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfSubmittedScoringTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, self::STATUS_SUBMITTED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfSubmittedReviewTasks(
        ItemAttempt $itemAttempt
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, self::STATUS_SUBMITTED);
    }

    /**
     * @throws ReflectionException
     */
    public function createTasksOfEachStatus(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        string $type = 'scoring'
    ): array {
        $statuses = [self::STATUS_UNSCORED, self::STATUS_SCORED, self::STATUS_SUBMITTED];

        $tasksCreated = [];
        foreach ($statuses as $status) {
            $tasks = $this->createTasks($numTasksToCreate, $itemAttempt, $type, $status);
            foreach ($tasks as $task) {
                $tasksCreated[] = $task;
            }
        }

        return $tasksCreated;
    }

    /**
     * @throws ReflectionException
     */
    private function createTaskEntity(
        ItemAttempt $itemAttempt,
        string $type,
        string $status = self::STATUS_UNSCORED,
        ?string $note = null,
        ?bool $isBookmarked = null,
        bool $withHighlights = false
    ): Task {
        ++self::$taskCounter;

        $userId = $this->targetUser !== null
            ? $this->targetUser->getUsername()
            : $itemAttempt->getTaoTestTakerId();

        $task = new Task(
            TaskType::fromString($type),
            $userId,
            $this->sessionTokenId
        );
        $task->setItemAttempt($itemAttempt);

        $this->setId($task);

        $task->setStatus($status)
            ->setNote($note ?? uniqid('', true));

        // Each odd task is bookmarked
        $task->setBookmarked($isBookmarked ?? (bool)(self::$taskCounter % 2));
        if (in_array($status, [self::STATUS_SCORED, self::STATUS_SUBMITTED], true)) {
            $task->setScoredAt(Carbon::now()->addSeconds(self::$taskCounter));
            $this->addScoresToTask($itemAttempt, $task);
        }

        if ($withHighlights) {
            $task->setHighlights(
                [
                    'highlights' => [
                        'highlighted' => true,
                        'inlineRanges' => [
                            'groupId' => 1,
                            'startOffset' => 2,
                            'endOffset' => 3,
                        ],
                    ],
                ]
            );
        }
    
        $task->setOrderNumber(self::$taskCounter-1);

        $this->entityManager->persist($task);

        return $task;
    }

    private function addScoresToTask(ItemAttempt $itemAttempt, Task $task): void
    {
        $item = $itemAttempt->getItem();
        $outcomeDeclarations = $item->getOutcomeDeclarations();

        foreach ($outcomeDeclarations as $outcomeDeclaration) {
            $taskScore = TaskScoreFactory::create($outcomeDeclaration, null, 5);
            $task->getTaskScores()->add($taskScore);
        }
    }
}
