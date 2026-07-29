<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Domain\ValueObject\TaskType;
use App\Factory\TaskFactory;
use App\Factory\TaskScoreFactory;
use App\Model\OutcomeDeclaration\OutcomeDeclaration;
use App\Model\OutcomeDeclaration\OutcomeDeclarationCollection;
use App\Repository\ItemAttemptRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Service\Task\TaskCreator;
use App\Service\Task\TaskSorter;
use Doctrine\ORM\ORMException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Throwable;

class TaskCreatorTest extends TestCase
{
    private const IS_APPEAL = false;
    private TaskFactory $taskFactoryMock;
    private TaskRepository $taskRepositoryMock;
    private TaskScoreFactory $taskScoreFactoryMock;
    private ItemAttemptRepository $itemAttemptRepositoryMock;
    private LoggerInterface $loggerMock;
    private TaskCreator $subject;

    protected function setUp(): void
    {
        $this->taskFactoryMock = $this->createMock(TaskFactory::class);
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->taskScoreFactoryMock = new TaskScoreFactory();
        $this->itemAttemptRepositoryMock = $this->createMock(ItemAttemptRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new TaskCreator(
            $this->taskFactoryMock,
            $this->taskRepositoryMock,
            $this->taskScoreFactoryMock,
            $this->loggerMock
        );
    }

    /**
     * @throws Throwable
     * @throws ORMException
     */
    public function testItCanCreateTask(): void
    {
        $itemAttemptMock = $this->prepareItemAttemptMock($numOutcomeDeclarations = 3);
        $task = new Task(TaskType::fromString('scoring'), 'user-1', 'session-1', self::IS_APPEAL);
        $task->setItemAttempt($itemAttemptMock);

        $sessionMock = $this->createMock(SessionToken::class);
        $sessionMock->method('getUserId')->willReturn('user-1');
        $sessionMock->method('getId')->willReturn(new SessionTokenId('session-1'));

        $this->taskFactoryMock
            ->expects(self::once())
            ->method('createFromItemAttempt')
            ->with(
                $itemAttemptMock,
                TaskType::fromString('scoring'),
                $sessionMock
            )
            ->willReturn($task);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('persist')
            ->with($this->isInstanceOf(Task::class));

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('flush');

        $taskCreated = $this->subject->createTaskForItemAttempt(
            $itemAttemptMock,
            TaskType::scoring(),
            $sessionMock,
        );

        self::assertSame(3, $taskCreated->getTaskScores()->count());
    }

    private function prepareItemAttemptMock(
        int $numOutcomeDeclarations
    ): ItemAttempt {
        $outcomeDeclarationMocks = array_map(
            function (): OutcomeDeclaration {
                return $this->createMock(OutcomeDeclaration::class);
            },
            range(1, $numOutcomeDeclarations)
        );

        $itemMock = $this->createMock(Item::class);
        $itemMock->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection($outcomeDeclarationMocks));

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getItem')->willReturn($itemMock);

        return $itemAttemptMock;
    }
}
