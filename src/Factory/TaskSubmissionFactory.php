<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;
use App\Domain\Entity\TaskSubmission;

readonly class TaskSubmissionFactory
{
    public function createFromTask(
        Task $task,
        string $submissionId,
        ?DeliveryExecutionScoring $deliveryExecutionScoring = null
    ): TaskSubmission
    {
        return new TaskSubmission(
            $submissionId,
            $task,
            $task->getTaskScores(),
            $task->getScoredAt(),
            $task->getSubmittedAt(),
            $task->getNote(),
            $task->isBookmarked(),
            $task->getOrderNumber(),
            $task->getHighlights(),
            $deliveryExecutionScoring?->isSuspicious() ?? false,
            $deliveryExecutionScoring?->hasNotEnoughBasisForAssessment() ?? false,
        );
    }
}
