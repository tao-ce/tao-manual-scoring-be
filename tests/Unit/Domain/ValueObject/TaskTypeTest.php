<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject;

use App\Domain\Exception\TaskTypeException;
use App\Domain\ValueObject\TaskType;
use PHPUnit\Framework\TestCase;

class TaskTypeTest extends TestCase
{
    /**
     * @dataProvider invalidDataProvider
     */
    public function testTaskTypeThrowsExceptionAtInvalidData(string $type, string $expectedErrorMessage): void
    {
        $this->expectException(TaskTypeException::class);
        $this->expectExceptionMessage($expectedErrorMessage);

        TaskType::fromString($type);
    }

    public function invalidDataProvider(): array
    {
        return [
            ['', 'Task type cannot be empty'],
            ['foo', 'Task type `foo` is invalid'],
        ];
    }

    /**
     * @dataProvider validDataProvider
     */
    public function testTaskTypeForExpectedStringRepresentation(TaskType $taskType, $expectedStringRepresentation): void
    {
        self::assertSame($expectedStringRepresentation, $taskType->asString());
    }

    public function validDataProvider(): array
    {
        return [
            [TaskType::scoring(), 'scoring'],
            [TaskType::review(), 'review'],
        ];
    }

    public function testTaskTypeEqualsTo(): void
    {
        self::assertTrue(TaskType::scoring()->equalsTo(TaskType::scoring()));
        self::assertFalse(TaskType::scoring()->equalsTo(TaskType::review()));
        self::assertTrue(TaskType::review()->equalsTo(TaskType::review()));
        self::assertFalse(TaskType::review()->equalsTo(TaskType::scoring()));
    }
}
