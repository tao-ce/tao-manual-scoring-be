<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\ValueObject\Id\TaskSubmissionId;
use App\Model\TaskScore\TaskScoreCollection;
use DateTimeInterface;

class TaskSubmission extends AbstractEntity
{
    public function __construct(
        private readonly string $submissionId,
        private readonly Task $task,
        private readonly TaskScoreCollection $taskScores,
        private readonly DateTimeInterface $scoredAt,
        private readonly DateTimeInterface $submittedAt,
        private readonly ?string $note,
        private readonly bool $bookmarked,
        private readonly int $orderNumber,
        private readonly array $highlights,
        private bool $suspicious = false,
        private bool $notEnoughBasisForAssessment = false,
    )
    { }

    public function getId(): TaskSubmissionId
    {
        return $this->sanitizeId(TaskSubmissionId::class);
    }

    public function getSubmissionId(): string
    {
        return $this->submissionId;
    }

    public function getTask(): Task
    {
        return $this->task;
    }

    public function getTaskScores(): TaskScoreCollection
    {
        return $this->taskScores;
    }

    public function getScoredAt(): ?DateTimeInterface
    {
        return $this->scoredAt;
    }

    public function getSubmittedAt(): ?DateTimeInterface
    {
        return $this->submittedAt;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function isBookmarked(): bool
    {
        return $this->bookmarked;
    }

    public function getOrderNumber(): int
    {
        return $this->orderNumber;
    }

    public function getHighlights(): array
    {
        return $this->highlights;
    }

    public function isSuspicious(): bool
    {
        return $this->suspicious;
    }

    public function hasNotEnoughBasisForAssessment(): bool
    {
        return $this->notEnoughBasisForAssessment;
    }
}
