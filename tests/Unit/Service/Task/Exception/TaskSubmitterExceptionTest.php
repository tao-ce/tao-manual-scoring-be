<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task\Exception;

use App\Service\Task\Exception\TaskSubmitterException;
use PHPUnit\Framework\TestCase;

class TaskSubmitterExceptionTest extends TestCase
{
    public function testNoTasksToBeSubmitted(): void
    {
        self::expectException(TaskSubmitterException::class);
        self::expectExceptionMessage('No tasks to be submitted');

        throw TaskSubmitterException::noTasksToBeSubmitted();
    }
}
