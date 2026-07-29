<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Task;

use App\Domain\Entity\Task;
use App\Model\TaskScore\TaskScore;
use App\Validator\Exception\RequestValidationException;

class UpdateTaskOutcomeDeclarationValidator
{
    public function validateOutcomeDeclarations(array $outcomeDeclarations, Task $task): void
    {
        foreach ($outcomeDeclarations as $outcomeDeclaration) {
            $receivedTaskScoreId = $outcomeDeclaration['taskScoreId'];
            $receivedQtiIdentifier = $outcomeDeclaration['qtiIdentifier'];
            $receivedOutcomeDeclarationId = $outcomeDeclaration['outcomeDeclarationId'];
            $scoreValue = $outcomeDeclaration['value'];

            $found = false;

            /* @var TaskScore $taskScore */
            foreach ($task->getTaskScores() as $taskScore) {
                $taskScoreOutcomeDeclaration = $taskScore->getOutcomeDeclaration();
                if ($taskScore->getId() === $receivedTaskScoreId) {
                    $found = true;
                    $minimumValue = $taskScoreOutcomeDeclaration->getMinimumValue();
                    $maximumValue = $taskScoreOutcomeDeclaration->getMaximumValue();
                    $isScoringScale = $taskScoreOutcomeDeclaration->hasScoringScale();

                    if (null !== $scoreValue) {
                        if (!$isScoringScale && ($scoreValue < $minimumValue || $scoreValue > $maximumValue)) {
                            throw RequestValidationException::fromFormat(
                                $this->getFormat('The given value of "%d" for outcome declaration is out of range [%d, %d] for task.'),
                                $scoreValue,
                                $minimumValue,
                                $maximumValue,
                                $task->getId()->asString(),
                                $taskScoreOutcomeDeclaration->getId(),
                                $taskScore->getId()
                            );
                        } else if ($isScoringScale && !in_array($scoreValue, $taskScoreOutcomeDeclaration->getScoringScaleRange())) {
                            throw RequestValidationException::fromFormat(
                                $this->getFormat('The given value of "%d" for scale based outcome declaration is not within allowed values [%s] for task.'),
                                $scoreValue,
                                implode(',', $taskScoreOutcomeDeclaration->getScoringScaleRange()),
                                $task->getId()->asString(),
                                $taskScoreOutcomeDeclaration->getId(),
                                $taskScore->getId()
                            );
                        }
                    }

                    $taskScoreOutcomeDeclarationId = $taskScore->getOutcomeDeclaration()->getId();
                    if ($taskScoreOutcomeDeclarationId !== $receivedOutcomeDeclarationId) {
                        throw RequestValidationException::fromFormat(
                            $this->getFormat('Received invalid outcome declaration id "%s", expected "%s" for task.'),
                            $receivedOutcomeDeclarationId,
                            $taskScoreOutcomeDeclarationId,
                            $task->getId()->asString(),
                            $taskScoreOutcomeDeclaration->getId(),
                            $taskScore->getId()
                        );
                    }

                    $taskScoreQtiIdentifier = $taskScore->getOutcomeDeclaration()->getQtiIdentifier();
                    if ($taskScoreQtiIdentifier !== $receivedQtiIdentifier) {
                        throw RequestValidationException::fromFormat(
                            $this->getFormat('Received invalid outcome declaration QTI identifier "%s", expected "%s" for task.'),
                            $receivedQtiIdentifier,
                            $taskScoreQtiIdentifier,
                            $task->getId()->asString(),
                            $taskScoreOutcomeDeclaration->getId(),
                            $taskScore->getId()
                        );
                    }
                }
            }

            if (!$found) {
                throw RequestValidationException::fromFormat(
                    $this->getFormat('Received unknown task score id "%s" for task.'),
                    $receivedTaskScoreId,
                    $task->getId()->asString(),
                    $taskScoreOutcomeDeclaration->getId(),
                    $taskScore->getId()
                );
            }
        }
    }

    private function getFormat(string $message): string
    {
        return
            'UpdateTaskRequestValidation error has occurred. '
            . $message
            . ' [taskId = "%s", outcomeDeclarationId = "%s", taskScoreId = "%s"]';
    }
}
