<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores\Reconcile;

use App\Domain\Entity\TaskSubmission;

class TaskCollectionFilter
{
    private array $errors = [];

    public function filterTaskCollection(
        array $taskSubmissions,
        array $dataStoreData
    ): array {
        $filteredTaskSubmissionCollection = [];
        $this->errors = [];

        /** @var TaskSubmission $taskSubmission */
        foreach ($taskSubmissions as $taskSubmission) {
            if (
                $taskSubmission->getTask()->getItemId() !== $dataStoreData['itemId']
                || $taskSubmission->getTask()->getItem()->getTitle() !== $dataStoreData['qtiLabel']
            ) {
                continue;
            }

            if (empty($dataStoreData['rawOutcomes'])) {
                $this->errors[] = sprintf(
                    'No raw outcomes found for task submission %s in dataStore for deliveryExecutionId %s',
                    $taskSubmission->getId(),
                    $dataStoreData['deliveryExecutionId']
                );
                continue;
            }

            $itemId = $taskSubmission->getTask()->getItem()->getId()->asString();
            if (!isset($filteredTaskSubmissionCollection[$itemId])) {
                $filteredTaskSubmissionCollection[$itemId] = $taskSubmission;
            } else {
                if ($filteredTaskSubmissionCollection[$itemId]->getSubmittedAt() < $taskSubmission->getSubmittedAt()) {
                    $filteredTaskSubmissionCollection[$itemId] = $taskSubmission;
                }
            }
        }

        return $filteredTaskSubmissionCollection;
    }

    public function getErrors(): array
    {
        return $this->errors;
    }
}
