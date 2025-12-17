<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Enrollment;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\TaskType;
use Carbon\Carbon;
use Random\RandomException;
use ReflectionException;

class TaskCreator extends AbstractEntityCreator
{
    private const STATUS_UNSCORED = 'unscored';
    private const STATUS_SCORED = 'scored';
    private const STATUS_SUBMITTED = 'submitted';

    private static $taskCounter = 0;

    /**
     * @throws ReflectionException
     */
    public function createTasks(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        string $type,
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        for ($i = 0, $createdTasks = []; $i < $numTasksToCreate; ++$i) {
            $createdTasks[] = $this->createTaskEntity(
                $itemAttempt,
                $type,
                $enrollment,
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
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        return $this->createTasks(
            $numTasksToCreate,
            $itemAttempt,
            'scoring',
            $enrollment,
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
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): array {
        return $this->createTasks(
            $numTasksToCreate,
            $itemAttempt,
            'review',
            $enrollment,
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
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        string $note = null,
        bool $isBookmarked = false,
        bool $withHighlights = false
    ): Task {
        $task = $this->createTaskEntity(
            $itemAttempt,
            $type,
            $enrollment,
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
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        bool $isBookmarked = false
    ): array {
        return $this->createTasks(random_int(1, 10), $itemAttempt, 'scoring', $enrollment, $status, null, $isBookmarked);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfReviewTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        bool $isBookmarked = false
    ): array {
        return $this->createTasks(random_int(1, 10), $itemAttempt, 'review', $enrollment, $status, null, $isBookmarked);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfUnscoredScoringTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, $enrollment);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfBookmarkedScoredScoringTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, $enrollment, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfUnscoredReviewTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, $enrollment);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredScoringTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, $enrollment, self::STATUS_SCORED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredScoringBookmarkedTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, $enrollment, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredReviewTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, $enrollment, self::STATUS_SCORED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfScoredReviewBookmarkedTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, $enrollment, self::STATUS_SCORED, true);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfSubmittedScoringTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfScoringTasks($itemAttempt, $enrollment, self::STATUS_SUBMITTED);
    }

    /**
     * @throws RandomException
     * @throws ReflectionException
     */
    public function createRandomNumberOfSubmittedReviewTasks(
        ItemAttempt $itemAttempt,
        Enrollment $enrollment = null
    ): array {
        return $this->createRandomNumberOfReviewTasks($itemAttempt, $enrollment, self::STATUS_SUBMITTED);
    }

    /**
     * @throws ReflectionException
     */
    public function createTasksOfEachStatus(
        int $numTasksToCreate,
        ItemAttempt $itemAttempt,
        ?Enrollment $enrollment = null,
        string $type = 'scoring'
    ): array {
        $statuses = [self::STATUS_UNSCORED, self::STATUS_SCORED, self::STATUS_SUBMITTED];

        $tasksCreated = [];
        foreach ($statuses as $status) {
            $tasks = $this->createTasks($numTasksToCreate, $itemAttempt, $type, $enrollment, $status);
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
        Enrollment $enrollment = null,
        string $status = self::STATUS_UNSCORED,
        string $note = null,
        bool $isBookmarked = null,
        bool $withHighlights = false
    ): Task {
        ++self::$taskCounter;

        $task = new Task($itemAttempt, TaskType::fromString($type));

        $this->setId($task);

        $task->setStatus($status)
            ->setNote($note ?? uniqid('', true));

        if ($enrollment) {
            $task->setEnrollment($enrollment);
        }

        // Each odd task is bookmarked
        $task->setBookmarked($isBookmarked ?? (bool)(self::$taskCounter % 2));
        if (in_array($status, [self::STATUS_SCORED, self::STATUS_SUBMITTED], true)) {
            $task->setScoredAt(Carbon::now()->addSeconds(self::$taskCounter));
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
}
