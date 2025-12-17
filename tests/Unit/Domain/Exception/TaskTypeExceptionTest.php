<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\TaskTypeException;
use PHPUnit\Framework\TestCase;

class TaskTypeExceptionTest extends TestCase
{
    public function testEmpty(): void
    {
        $this->expectException(TaskTypeException::class);
        $this->expectExceptionMessage('Task type cannot be empty');

        throw TaskTypeException::empty();
    }

    public function testInvalid(): void
    {
        $this->expectException(TaskTypeException::class);
        $this->expectExceptionMessage('Task type `foo` is invalid');

        throw TaskTypeException::invalid('foo');
    }
}
