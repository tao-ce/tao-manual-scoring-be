<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\TaskStatusException;
use PHPUnit\Framework\TestCase;

class TaskStatusExceptionTest extends TestCase
{
    public function testInvalidSystemUserRole(): void
    {
        $this->expectException(TaskStatusException::class);
        $this->expectExceptionMessage('"foo" is not on a list of allowed statuses: (unscored, scored, submitting, submitted, cancelled)');

        throw TaskStatusException::invalidValue('foo');
    }
}
