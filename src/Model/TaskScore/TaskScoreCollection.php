<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Model\TaskScore;

use App\Collection\SerializableCollection;

use App\Factory\OutcomeDeclarationFactory;
use App\Factory\TaskScoreFactory;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;

class TaskScoreCollection extends SerializableCollection
{
    protected function getSupportedElement(): string
    {
        return TaskScore::class;
    }

    public function getScoreByOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): ?TaskScore
    {
        /** @var TaskScore $taskScore */
        foreach ($this->toArray() as $taskScore) {
            if ($taskScore->getOutcomeDeclarationId() === $outcomeDeclaration->getQtiIdentifier()) {
                return $taskScore;
            }
        }

        return null;
    }

    public function areAllOutcomeDeclarationScored(): bool
    {
        return array_reduce(
            $this->toArray(),
            static function ($hasValue, TaskScore $taskScore): bool {
                return $hasValue && $taskScore->hasValue();
            },
            true
        );
    }

    protected function jsonDeserializeElement(array $element): TaskScore
    {
        return TaskScoreFactory::create(
            OutcomeDeclarationFactory::createFromData($element['outcomeDeclaration']),
            $element['id'],
            $element['value']
        );
    }
}
