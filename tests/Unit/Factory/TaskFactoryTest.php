<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\TaskType;
use App\Factory\TaskFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TaskFactoryTest extends TestCase
{
    /** @var ItemAttempt|MockObject */
    private $itemAttemptMock;

    /** @var SessionToken|MockObject */
    private $sessionMock;

    /** @var TaskFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->itemAttemptMock = $this->createMock(ItemAttempt::class);
        $this->sessionMock = $this->createMock(SessionToken::class);
        $this->sessionMock->method('getUserId')->willReturn('userId');
        $this->sessionMock->method('getId')->willReturn(new SessionTokenId('session-1'));

        $this->subject = new TaskFactory();
    }

    public function testItCanCreateScoringTask(): void
    {
        $this->sessionMock->method('isAppeal')->willReturn(false);
        $task = $this->subject->createFromItemAttempt(
            $this->itemAttemptMock, TaskType::fromString('scoring'), $this->sessionMock
        );
        self::assertSame($this->itemAttemptMock, $task->getItemAttempt());
        self::assertTrue($task->isScoring());
        self::assertFalse($task->isReview());
    }

    public function testItCanCreateReviewTask(): void
    {
        $this->sessionMock->method('isAppeal')->willReturn(true);
        $task = $this->subject->createFromItemAttempt(
            $this->itemAttemptMock, TaskType::fromString('review'),  $this->sessionMock
        );

        self::assertTrue($task->isReview());
        self::assertTrue($task->isAppeal());
        self::assertFalse($task->isScoring());
    }
}
