<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway\Context;

use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use OAT\Library\GraderMessengerBridge\Context\Exception\ContextInvalidArgumentException;
use OAT\Library\GraderMessengerBridge\Context\OutcomeDeclarationContext;
use OAT\Library\GraderMessengerBridge\Context\OutcomeDeclarationContextCollection;

final class OutcomeDeclarationCollectionFactory
{
    public function create(TaskScoreCollection $taskScores, bool $hasNotEnoughBasisForAssessment): OutcomeDeclarationContextCollection
    {
        $outcomeDeclarationContextCollection = new OutcomeDeclarationContextCollection();

        /** @var TaskScore $taskScore */
        foreach ($taskScores as $taskScore) {

            if (null === $taskScore->getValue() && !$hasNotEnoughBasisForAssessment) {
                throw ContextInvalidArgumentException::invalidScore();
            }

            $outcomeDeclarationContext = new OutcomeDeclarationContext(
                $taskScore->getOutcomeDeclarationId(),
                $taskScore->getValue()
            );

            if (null !== $taskScore->getValue() && $taskScore->getOutcomeDeclaration()->hasScoringScale()) {
                $scaleMap = $taskScore->getOutcomeDeclaration()->getScoringScaleMap();

                if (!isset($scaleMap[$taskScore->getValue()])) {
                    throw ContextInvalidArgumentException::invalidScaleValue($taskScore->getValue());
                }

                $outcomeDeclarationContext->setScale($scaleMap[$taskScore->getValue()]);
            }

            $outcomeDeclarationContextCollection->addOutcomeDeclaration(
                $outcomeDeclarationContext
            );
        }

        if (!$hasNotEnoughBasisForAssessment && empty($outcomeDeclarationContextCollection->getOutcomeDeclarations())) {
            throw ContextInvalidArgumentException::invalidOutcomeDeclarations();
        }

        return $outcomeDeclarationContextCollection;
    }
}
