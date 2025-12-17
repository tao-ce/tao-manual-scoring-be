<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Model\WorkProgress;

final class WorkProgressFactory
{
    public static function createFromNumberArray(array $workProgress): WorkProgress
    {
        return self::create(
            isset($workProgress['numTasksUnscored']) ? (int) $workProgress['numTasksUnscored'] : 0,
            isset($workProgress['numTasksScored']) ? (int) $workProgress['numTasksScored'] : 0,
            isset($workProgress['numTasksSubmitted']) ? (int) $workProgress['numTasksSubmitted'] : 0,
            isset($workProgress['numTasksBookmarked']) ? (int) $workProgress['numTasksBookmarked'] : 0
        );
    }

    public static function createFromArray(array $workProgress): WorkProgress
    {
        return self::create(
            isset($workProgress['unprocessed']) ? (int) $workProgress['unprocessed'] : 0,
            isset($workProgress['processed']) ? (int) $workProgress['processed'] : 0,
            isset($workProgress['submitted']) ? (int) $workProgress['submitted'] : 0,
            isset($workProgress['bookmarked']) ? (int) $workProgress['bookmarked'] : 0
        );
    }

    public static function create(int $unprocessed, int $processed, int $submitted, int $bookmarked): WorkProgress
    {
        return new WorkProgress(
            $unprocessed,
            $processed,
            $submitted,
            $bookmarked
        );
    }
}
