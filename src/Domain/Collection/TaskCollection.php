<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Collection;

use App\Collection\StrictCollection;
use App\Domain\Entity\Task;

class TaskCollection extends StrictCollection
{
    public function __construct(array $elements = [])
    {
        parent::__construct(Task::class, $elements);
    }

    public function getScored(): self
    {
        return $this->getByStatus(Task::STATUS_SCORED);
    }

    public function getUnscored(): self
    {
        return $this->getByStatus(Task::STATUS_UNSCORED);
    }

    public function getSubmitted(): self
    {
        return $this
            ->getByStatus(Task::STATUS_SUBMITTED)
            ->filter(
                static function (Task $task): bool {
                    return null !== $task->getSubmittedAt();
                }
            );
    }

    private function getByStatus(string $status): self
    {
        return $this->filter(
            static function (Task $task) use ($status): bool {
                return $task->getStatus() === $status;
            }
        );
    }

    public function getReviewTasks(): self
    {
        return $this->filter(
            static function (Task $task): bool {

                return (
                    $task->isReview()
                );
            }
        );
    }

    public function getIsBookmarked(): self
    {
        return $this->filter(
            static function (Task $task): bool {
                return $task->isBookmarked();
            }
        );
    }

    public function hasIsBookmarked(): bool
    {
        return 0 !== $this->getIsBookmarked()->count();
    }

    public function hasUnscored(): bool
    {
        return 0 !== $this->getUnscored()->count();
    }
}
