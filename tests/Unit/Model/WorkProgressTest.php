<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Model;

use App\Model\WorkProgress;
use PHPUnit\Framework\TestCase;

class WorkProgressTest extends TestCase
{
    public function testToArrayOfWorkProgress(): void
    {
        $progress = new WorkProgress(5, 10, 15, 1);

        self::assertSame(
            [
                'numTasksUnscored' => 5,
                'numTasksScored' => 10,
                'numTasksSubmitted' => 15,
                'numTasksBookmarked' => 1,
            ],
            $progress->toArray()
        );
    }

    public function testAddWorkProgress(): void
    {
        $progressInitial = new WorkProgress(5, 10, 15, 1);
        $newProgress = $progressInitial->add(
            new WorkProgress(1, 2, 3, 3),
            new WorkProgress(5, 5, 5, 4)
        );

        // WorkProgress should be immutable
        self::assertSame(
            [
                'numTasksUnscored' => 5,
                'numTasksScored' => 10,
                'numTasksSubmitted' => 15,
                'numTasksBookmarked' => 1,
            ],
            $progressInitial->toArray()
        );

        self::assertSame(
            [
                'numTasksUnscored' => 11,
                'numTasksScored' => 17,
                'numTasksSubmitted' => 23,
                'numTasksBookmarked' => 8,
            ],
            $newProgress->toArray()
        );
    }
}
