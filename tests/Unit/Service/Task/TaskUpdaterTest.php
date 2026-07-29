<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Domain\Exception\EntityIdIsNotSetException;
use App\Domain\ValueObject\TaskType;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\TaskScore\TaskScore;
use App\Model\TaskScore\TaskScoreCollection;
use App\Repository\TaskRepository;
use App\Service\DeliveryExecutionScoring\DeliveryExecutionScoringGetter;
use App\Service\Task\TaskUpdater;
use Carbon\Carbon;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\OptimisticLockException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use stdClass;

class TaskUpdaterTest extends TestCase
{

    private TaskUpdater $subject;
    private TaskRepository|MockObject $taskRepositoryMock;
    private DeliveryExecutionScoringGetter|MockObject $deliveryExecutionScoringGetter;
    private Task $task;

    protected function setUp(): void
    {
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->deliveryExecutionScoringGetter = $this->createMock(DeliveryExecutionScoringGetter::class);

        $itemMock = $this->createMock(Item::class);
        $itemMock
            ->method('getTaoDeliveryId')
            ->willReturn('tao-delivery-id');

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock
            ->method('getItem')
            ->willReturn($itemMock);

        $this->task = new Task(
            TaskType::fromString('scoring'),
            'user-id-1',
            'session-token-id-1');

        $this->task->setItemAttempt($itemAttemptMock);
        $this->subject = new TaskUpdater(
            $this->taskRepositoryMock,
            $this->deliveryExecutionScoringGetter,
            $this->createMock(LoggerInterface::class)
        );
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateTaskNote(): void
    {
        $this->assertNull($this->task->getNote());
        $this->subject->updateTaskWithValues($this->task, ($newNote = 'new note'), null, null, null);
        $this->assertSame($newNote, $this->task->getNote());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateTaskBookmarked(): void
    {
        $this->assertFalse($this->task->isBookmarked());
        $this->subject->updateTaskWithValues($this->task, null, true, null, null);
        $this->assertTrue($this->task->isBookmarked());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateHighlights(): void
    {
        $this->assertEmpty($this->task->getHighlights());
        $this->subject->updateTaskWithValues($this->task, null, true, ($highlights = [1, 2, 3]), null);
        $this->assertSame($highlights, $this->task->getHighlights());
    }

    /**
     * @throws Exception
     */
    public function testItCanUpdateOutcomeDeclarations(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(333));

        $outcomeDeclaration = new OutcomeDeclaration(
            'outComeDeclarationId',
            'qtiIdentifier',
            0,
            123,
            'interpretation',
            'longInterpretation',
        );

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->expects($this->once())
            ->method('getOutcomeDeclaration')
            ->willReturn($outcomeDeclaration);
        $taskScoreMock
            ->expects($this->any())
            ->method('setValue')
            ->with(123);

        $this->task
            ->setTaskScores(new TaskScoreCollection([$taskScoreMock]))
            ->setStatus('unscored');

        $this->subject->updateTaskWithValues(
            $this->task,
            null,
            null,
            null,
            [
                'taskScoreId-outcomeDeclarationId-qtiIdentifier' => 123
            ]
        );

        self::assertSame(333, $this->task->getScoredAt()->getTimestamp());
        self::assertSame('unscored', $this->task->getStatus());

        Carbon::setTestNow();
    }


    /**
     * @throws Exception
     */
    public function testUpdateTaskWithValueThrowsException(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(333));

        $outcomeDeclaration = new OutcomeDeclaration(
            'outComeDeclarationId',
            'qtiIdentifier',
            0,
            123,
            'interpretation',
            'longInterpretation',
        );

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->expects($this->once())
            ->method('getOutcomeDeclaration')
            ->willReturn($outcomeDeclaration);
        $taskScoreMock
            ->expects($this->any())
            ->method('setValue')
            ->with(123);
        $this
            ->taskRepositoryMock
            ->expects(self::once())
            ->method('flush')
            ->willThrowException(new EntityIdIsNotSetException('Id is not set for App\Domain\Entity\Task'));

        $this->task
            ->setTaskScores(new TaskScoreCollection([$taskScoreMock]))
            ->setStatus('unscored');

        $this->expectException(EntityIdIsNotSetException::class);
        $this->expectExceptionMessage('Id is not set for App\Domain\Entity\Task');

        $this->subject->updateTaskWithValues(
            $this->task,
            null,
            null,
            null,
            [
                'taskScoreId-outcomeDeclarationId-qtiIdentifier' => 123
            ]
        );

        self::assertSame(333, $this->task->getScoredAt()->getTimestamp());
        self::assertSame('unscored', $this->task->getStatus());

        Carbon::setTestNow();
    }

    /**
     * @throws Exception
     */
    public function testUpdateOutcomeDeclarationsWithKeyNotFound(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(333));

        $outcomeDeclaration = new OutcomeDeclaration(
            'outComeDeclarationId',
            'qtiIdentifier',
            0,
            123,
            'interpretation',
            'longInterpretation',
        );

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->expects($this->once())
            ->method('getOutcomeDeclaration')
            ->willReturn($outcomeDeclaration);
        $taskScoreMock
            ->expects(self::never())
            ->method('setValue')
            ->with(123);

        $this->task
            ->setTaskScores(new TaskScoreCollection([$taskScoreMock]))
            ->setStatus('unscored');

        $this->subject->updateTaskWithValues(
            $this->task,
            null,
            null,
            null,
            [
                'keyNotFound' => 123
            ]
        );

        self::assertSame(333, $this->task->getScoredAt()->getTimestamp());
        self::assertSame('unscored', $this->task->getStatus());

        Carbon::setTestNow();
    }

    /**
     * @throws Exception
     */
    public function testUpdateTaskWithValuesWhenEverythingScored(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(444));

        $outcomeDeclaration = new OutcomeDeclaration(
            'outComeDeclarationId',
            'qtiIdentifier',
            0,
            123,
            'interpretation',
            'longInterpretation',
        );

        $taskScoreMock = $this->createMock(TaskScore::class);
        $taskScoreMock
            ->expects($this->once())
            ->method('getOutcomeDeclaration')
            ->willReturn($outcomeDeclaration);
        $taskScoreMock
            ->expects($this->once())
            ->method('hasValue')
            ->willReturn(true);

        $this->task
            ->setTaskScores(new TaskScoreCollection([$taskScoreMock]))
            ->setStatus('unscored');

        $this->subject->updateTaskWithValues(
            $this->task,
            null,
            null,
            null,
            [
                'taskScoreId-outcomeDeclarationId-qtiIdentifier' => 123
            ]
        );

        self::assertSame(444, $this->task->getScoredAt()->getTimestamp());
        self::assertSame('scored', $this->task->getStatus());

        Carbon::setTestNow();
    }
}
