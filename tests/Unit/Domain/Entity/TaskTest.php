<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Exception\EntityIdIsNotSetException;
use App\Domain\Exception\TaskTypeException;
use App\Domain\ValueObject\TaskType;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use Carbon\Carbon;
use DateTimeInterface;
use LogicException;
use PHPUnit\Framework\TestCase;

class TaskTest extends TestCase
{
    private const ITEM_QTI_IDENTIFIER = 'qtiIdentifier';
    private const ITEM_CATEGORY = 'category-1';
    private const IS_APPEAL = true;

    private DateTimeInterface $testNow;
    private Item $itemMock;
    private ItemAttempt $itemAttemptMock;
    private OutcomeDeclaration $outcomeDeclaration;
    private string $userId;
    private string $sessionTokenId;
    private Task $subject;

    protected function setUp(): void
    {
        $this->userId = 'user-1';
        $this->sessionTokenId = 'sessionTokenId';
        $this->testNow = Carbon::now();
        Carbon::setTestNow($this->testNow);

        $this->itemMock = $this->createMock(Item::class);
        $this->itemMock->method('getQtiIdentifier')->willReturn(self::ITEM_QTI_IDENTIFIER);
        $this->itemMock->method('getCategory')->willReturn(self::ITEM_CATEGORY);

        $this->itemAttemptMock = $this->createMock(ItemAttempt::class);
        $this->itemAttemptMock->method('getItem')->willReturn($this->itemMock);

        $this->outcomeDeclaration = new OutcomeDeclaration('id', 'qtiIdentifier', 0, 10);

        $this->subject = new Task(
            TaskType::fromString('scoring'),
            $this->userId,
            $this->sessionTokenId,
            self::IS_APPEAL
        );

        $this->subject->setItemAttempt($this->itemAttemptMock);
    }

    public function testGetId(): void
    {
        $this->expectException(EntityIdIsNotSetException::class);

        $this->subject->getId();
    }

    public function testGetSetStatus(): void
    {
        self::assertSame('unscored', $this->subject->getStatus());
        $itself = $this->subject->setStatus('scored');
        self::assertSame($itself, $this->subject);
        self::assertSame('scored', $this->subject->getStatus());
    }

    public function testSetStatusWithInvalidValue(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            '"invalid-status" is not on a list of allowed statuses: (unscored, scored, submitting, submitted, cancelled)'
        );

        $this->subject->setStatus('invalid-status');
    }

    public function testGetCreatedAt(): void
    {
        self::assertEquals($this->testNow, $this->subject->getCreatedAt());
    }

    public function testGetSetScoredAt(): void
    {
        self::assertNull($this->subject->getScoredAt());
        self::assertSame($this->subject, $this->subject->setScoredAt($this->testNow), 'Method chaining failure');
        self::assertEquals($this->testNow, $this->subject->getScoredAt());
        self::assertSame($this->subject, $this->subject->setScoredAt(null), 'Method chaining failure');
        self::assertNull($this->subject->getScoredAt());
    }

    public function testGetSetSubmittedAt(): void
    {
        self::assertNull($this->subject->getSubmittedAt());
        self::assertSame($this->subject, $this->subject->setSubmittedAt($this->testNow), 'Method chaining failure');
        self::assertEquals($this->testNow, $this->subject->getSubmittedAt());
        self::assertSame($this->subject, $this->subject->setSubmittedAt(null), 'Method chaining failure');
        self::assertNull($this->subject->getSubmittedAt());
    }

    public function testGetSetNote(): void
    {
        self::assertNull($this->subject->getNote());
        $itself = $this->subject->setNote('task note');
        self::assertSame($itself, $this->subject);
        self::assertSame('task note', $this->subject->getNote());
    }

    public function testGetSetIsBookmarked(): void
    {
        self::assertFalse($this->subject->isBookmarked());
        $this->subject->setBookmarked(true);
        self::assertTrue($this->subject->isBookmarked());
    }

    public function testGetSetHighlights(): void
    {
        self::assertEmpty($this->subject->getHighlights());
        $this->subject->setHighlights($highlights = [1, 2, 3]);
        self::assertSame($highlights, $this->subject->getHighlights());
    }

    public function testGetSetScores(): void
    {
        self::assertSame(0, $this->subject->getTaskScores()->count());

        $arrayCollection = new TaskScoreCollection([]);

        $this->subject->setTaskScores($arrayCollection);

        self::assertSame($arrayCollection, $this->subject->getTaskScores());
    }

    public function testGetScoreByOutcomeDeclaration(): void
    {
        $expectedTaskScore = new TaskScore('taskScoreId', $this->outcomeDeclaration);
        $taskScoreCollection = $this->createMock(TaskScoreCollection::class);
        $taskScoreCollection
            ->expects(self::once())
            ->method('getScoreByOutcomeDeclaration')
            ->with($this->outcomeDeclaration)
            ->willReturn($expectedTaskScore);

        $this->subject->setTaskScores($taskScoreCollection);

        $actualTaskScore = $this->subject->getScoreByOutcomeDeclaration($this->outcomeDeclaration);

        self::assertInstanceOf(TaskScore::class, $actualTaskScore);
        self::assertSame($expectedTaskScore->getValue(), $actualTaskScore->getValue());
    }

    public function testGetScoreByOutcomeDeclarationIfNotExist(): void
    {
        $score = $this->createMock(TaskScore::class);

        $score
            ->expects(self::once())
            ->method('getOutcomeDeclarationId')
            ->willReturn('foo');

        $this->subject->setTaskScores(new TaskScoreCollection([$score]));

        self::assertNull(
            $this->subject->getScoreByOutcomeDeclaration($this->outcomeDeclaration)
        );
    }

    public function testGetSetItemAttempt(): void
    {
        self::assertSame($this->itemAttemptMock, $this->subject->getItemAttempt());
    }

    public function testGetItem(): void
    {
        self::assertSame($this->itemMock, $this->subject->getItem());
    }

    public function testGetItemQtiId(): void
    {
        self::assertSame(self::ITEM_QTI_IDENTIFIER, $this->subject->getItemQtiId());
    }

    public function testNewTaskThrowsExceptionWithInvalidType(): void
    {
        $this->expectException(TaskTypeException::class);
        $this->expectExceptionMessage('Task type `xxx` is invalid');

        new Task(TaskType::fromString('xxx'), $this->userId, $this->sessionTokenId);
    }

    /**
     * @dataProvider forScoringDataProvider
     */
    public function testIsForScoring(string $taskType, bool $expectedResult): void
    {
        $task = new Task(TaskType::fromString($taskType), $this->userId, $this->sessionTokenId, self::IS_APPEAL);

        self::assertSame($expectedResult, $task->isScoring());
    }

    public function forScoringDataProvider(): array
    {
        return [
            ['scoring', true],
            ['review', false],
        ];
    }

    /**
     * @dataProvider forReviewDataProvider
     */
    public function testIsForReview(string $taskType, bool $expectedResult): void
    {
        $task = new Task(TaskType::fromString($taskType), $this->userId, $this->sessionTokenId, self::IS_APPEAL);

        self::assertSame($expectedResult, $task->isReview());
    }

    public function forReviewDataProvider(): array
    {
        return [
            ['scoring', false],
            ['review', true],
        ];
    }

    public function testReset(): void
    {
        $this->subject->setNote('some note');
        $this->subject->setBookmarked(true);
        $this->subject->setHighlights(['highlights']);
        $this->subject->setStatus('scored');

        self::assertSame('some note', $this->subject->getNote());
        self::assertTrue($this->subject->isBookmarked());
        self::assertEquals(['highlights'], $this->subject->getHighlights());
        self::assertSame('scored', $this->subject->getStatus());

        $this->subject->reset();

        self::assertNull($this->subject->getNote());
        self::assertFalse($this->subject->isBookmarked());
        self::assertEquals([], $this->subject->getHighlights());
        self::assertSame('unscored', $this->subject->getStatus());
    }

    public function testGettersReturnSafeDefaultsWhenConstructorPromotedPropertiesAreNotInitialized(): void
    {
        $task = (new \ReflectionClass(Task::class))->newInstanceWithoutConstructor();

        self::assertSame('', $task->getUserId());
        self::assertNull($task->getSessionTokenId());
        self::assertFalse($task->isAppeal());
    }
}
