<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task\Exception;

use App\Service\Task\Exception\TaskTypeMapperException;
use PHPUnit\Framework\TestCase;

class TaskTypeMapperExceptionTest extends TestCase
{
    public function testUnknownRole(): void
    {
        self::expectException(TaskTypeMapperException::class);
        self::expectExceptionMessage('Unknown role "foo"');

        throw TaskTypeMapperException::unknownRole('foo');
    }
}
