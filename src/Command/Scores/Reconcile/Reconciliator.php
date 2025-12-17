<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Command\Scores\Reconcile;

use App\Domain\Entity\TaskSubmission;
use App\Model\TaskScore\TaskScore;

class Reconciliator
{
    public function reconcile(array $taskSubmissionCollection, array $dataStoreData, array $errors): array
    {
        /** @var TaskSubmission $taskSubmission */
        foreach ($taskSubmissionCollection as $taskSubmission) {
            $taskScores = $taskSubmission->getTaskScores();
            if ($taskScores->isEmpty()) {
                $errors[] = sprintf(
                    'Task submission %s has no scores for deliveryExecutionId %s',
                    $taskSubmission->getId(),
                    $dataStoreData['deliveryExecutionId']
                );
                continue;
            }

            foreach ($dataStoreData['rawOutcomes'] as $outcome) {
                /** @var TaskScore $score */
                foreach ($taskScores as $score) {
                    if ($score->getOutcomeDeclaration()->getQtiIdentifier() === 'SCORE') {
                        continue;
                    }
                    if ($outcome['identifier'] === $score->getOutcomeDeclaration()->getQtiIdentifier()) {
                        if ((int)$outcome['value'] !== (int)$score->getValue()) {
                            $errors[] = sprintf(
                                'Score value mismatch for task submission `%s` outcome declaration `%s` dataStore value `%s` does not match task score value `%s` for deliveryExecutionId `%s`',
                                $taskSubmission->getId(),
                                $outcome['identifier'],
                                $outcome['value'],
                                $score->getValue(),
                                $dataStoreData['deliveryExecutionId']
                            );
                        }
                    }
                }
            }
        }

        return $errors;
    }
}
