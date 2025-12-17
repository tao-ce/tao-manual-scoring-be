<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use Ulid\Ulid;

class TaskScoreFactory
{
    public static function create(
        OutcomeDeclaration $outcomeDeclaration,
        ?string $id = null,
        ?int $value = null,
    ): TaskScore {
        $taskScore =  new TaskScore(
            $id ?? (string)Ulid::generate(),
            $outcomeDeclaration
        );
        $taskScore->setValue($value);

        return $taskScore;
    }
}
