<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\ItemAttempt;
use App\Domain\ValueObject\TaskType;
use App\Factory\TaskFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TaskFactoryTest extends TestCase
{
    /** @var ItemAttempt|MockObject */
    private $itemAttemptMock;

    /** @var TaskFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->itemAttemptMock = $this->createMock(ItemAttempt::class);

        $this->subject = new TaskFactory();
    }

    public function testItCanCreateTaskWithoutEnrollment(): void
    {
        $task = $this->subject->create(
            $this->itemAttemptMock, TaskType::fromString('scoring'), 'userId', 'sessionTokenId'
        );
        self::assertSame($this->itemAttemptMock, $task->getItemAttempt());
        self::assertTrue($task->isScoring());
        self::assertFalse($task->isReview());
    }

    public function testItCanCreateTaskWithEnrollment(): void
    {
        $task = $this->subject->create(
            $this->itemAttemptMock, TaskType::fromString('scoring'), 'userId', 'sessionTokenId'
        );
        self::assertSame($this->itemAttemptMock, $task->getItemAttempt());
        self::assertTrue($task->isScoring());
        self::assertFalse($task->isReview());
    }

    public function testItCanCreateReviewTask(): void
    {
        $task = $this->subject->create(
            $this->itemAttemptMock, TaskType::fromString('review'), 'userId', 'sessionTokenId'
        );

        self::assertTrue($task->isReview());
        self::assertFalse($task->isScoring());
    }
}
