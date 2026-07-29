<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\Context;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use OAT\Library\GraderMessengerBridge\Context\Exception\ContextInvalidArgumentException;
use OAT\Library\GraderMessengerBridge\Context\ScoreContext;
use OAT\Library\GraderMessengerBridge\Context\ScoreContextCollection;

readonly class ScoreContextCollectionFactory
{
    public function __construct(
        private OutcomeDeclarationCollectionFactory $outcomeDeclarationCollectionFactory
    ) { }

    public function create(TaskCollection $tasks, bool $hasNotEnoughBasisForAssessment = false): ScoreContextCollection
    {
        $scoreContextCollection = new ScoreContextCollection();

        /** @var Task $task */
        foreach ($tasks as $task) {
             $scoreContextCollection->addScoreContext(
                 new ScoreContext(
                     $task->getItemQtiId() ?? $task->getTestQtiId(),
                     (bool)$task->getTestId(),
                    $this->outcomeDeclarationCollectionFactory->create($task->getTaskScores(), $hasNotEnoughBasisForAssessment)
                 )
             );
        }

        if (empty($scoreContextCollection->getScores())) {
            throw ContextInvalidArgumentException::invalidScores();
        }

        return $scoreContextCollection;
    }
}
