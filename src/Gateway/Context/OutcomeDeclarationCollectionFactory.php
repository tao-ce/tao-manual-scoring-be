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
    public function create(TaskScoreCollection $taskScores): OutcomeDeclarationContextCollection
    {
        $outcomeDeclarationContextCollection = new OutcomeDeclarationContextCollection();

        /** @var TaskScore $taskScore */
        foreach ($taskScores as $taskScore) {
            $outcomeDeclarationContextCollection->addOutcomeDeclaration(
                new OutcomeDeclarationContext(
                    $taskScore->getOutcomeDeclarationId(),
                    $taskScore->getValue()
                )
            );
        }

        if (empty($outcomeDeclarationContextCollection->getOutcomeDeclarations())) {
            throw ContextInvalidArgumentException::invalidOutcomeDeclarations();
        }

        return $outcomeDeclarationContextCollection;
    }
}
