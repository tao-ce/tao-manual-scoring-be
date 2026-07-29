<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Task;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Gateway\Context\ScoreContextCollectionFactory;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\SessionTokenRepository;
use App\Repository\TaskRepository;
use App\Service\Task\Exception\TaskSubmitterException;
use App\Service\Task\TaskCollectionGetter;
use App\Service\Task\TaskStatusUpdater;
use App\Service\Task\TaskSubmitter;
use App\Service\TaskSubmission\TaskSubmissionCreator;
use Carbon\Carbon;
use OAT\Library\GraderMessengerBridge\Context\ScoreContext;
use OAT\Library\GraderMessengerBridge\Context\ScoreContextCollection;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class TaskSubmitterTest extends TestCase
{
    private TaskRepository $taskRepositoryMock;
    private LoggerInterface $loggerMock;
    private TaskStatusUpdater $taskStatusUpdaterMock;
    private ScoreContextCollectionFactory $scoreContextCollectionFactoryMock;
    private DeliveryExecutionScoringRepository $deliveryExecutionScoringRepositoryMock;
    private MessageBusInterface $messageBusMock;
    private TaskCollectionGetter $taskCollectionGetterMock;
    private TaskSubmissionCreator $taskSubmissionCreatorMock;
    private SessionTokenRepository $sessionTokenRepositoryMock;

    private TaskSubmitter $taskSubmitter;


    protected function setUp(): void
    {
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->taskStatusUpdaterMock = $this->createMock(TaskStatusUpdater::class);
        $this->scoreContextCollectionFactoryMock = $this->createMock(ScoreContextCollectionFactory::class);
        $this->deliveryExecutionScoringRepositoryMock = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->taskCollectionGetterMock = $this->createMock(TaskCollectionGetter::class);
        $this->taskSubmissionCreatorMock = $this->createMock(TaskSubmissionCreator::class);
        $this->sessionTokenRepositoryMock = $this->createMock(SessionTokenRepository::class);

        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->taskSubmitter = new TaskSubmitter(
            $this->taskRepositoryMock,
            $this->taskStatusUpdaterMock,
            $this->scoreContextCollectionFactoryMock,
            $this->deliveryExecutionScoringRepositoryMock,
            $this->messageBusMock,
            $this->taskCollectionGetterMock,
            $this->taskSubmissionCreatorMock,
            $this->loggerMock,
            $this->sessionTokenRepositoryMock
        );
    }

    public function testSubmitTasksNoTask(): void
    {
        $this->expectException(TaskSubmitterException::class);
        $this->expectExceptionMessage('No tasks to be submitted');

        $userMock = $this->createMock(User::class);
        $this->taskRepositoryMock
            ->expects($this->once())
            ->method('findAllToBeSubmittedUserLti')
            ->willReturn(new TaskCollection());

        $this->taskSubmitter->submitTasksOfUserLti($userMock, 'score', 'tenant-1');
    }

    /**
     * @throws TaskSubmitterException
     */
    public function testSubmitTasksOfUserLti(): void
    {
        $userMock = $this->createMock(User::class);
        $userMock->method('getUsername')->willReturn('username-1');

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock
            ->method('getTaoDeliveryExecutionId')
            ->willReturn('delivery-execution-1');

        $taskMock = $this->createMock(Task::class);
        $taskMock
            ->method('getItemAttempt')
            ->willReturn($itemAttemptMock);
        $taskMock
            ->method('getTaoDeliveryExecutionId')
            ->willReturn('delivery-execution-1');

        $taskMock
            ->method('isAppeal')
            ->willReturn(false);

        $taskMock
            ->method('getCreatedAt')
            ->willReturn(Carbon::now());

        $sessionTokenMock = $this->createMock(SessionToken::class);

        $taskCollection = new TaskCollection([$taskMock]);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findAllToBeSubmittedUserLti')
            ->with($userMock, 'score')
            ->willReturn($taskCollection);

        $this->taskStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusSubmitting')
            ->with($taskMock);

        $this->taskCollectionGetterMock
            ->expects(self::once())
            ->method('getSubmittableTasks')
            ->with($taskCollection)
            ->willReturn($taskCollection);

        $scoreContextMock = $this->createMock(ScoreContext::class);
        $scoreContextCollection = new ScoreContextCollection();
        $scoreContextCollection->addScoreContext($scoreContextMock);

        $this->scoreContextCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($taskCollection, false)
            ->willReturn($scoreContextCollection);

        $this->messageBusMock
            ->expects(self::once())
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $this->taskStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusScored')
            ->with($taskMock);

        $this->taskStatusUpdaterMock
            ->expects(self::once())
            ->method('updateStatusSubmitted')
            ->with($taskMock);

        $sessionTokenMock
            ->expects($this->once())
            ->method('isAppeal')
            ->willReturn(false);

        $sessionTokenMock
            ->expects($this->once())
            ->method('getScoringStrategy')
            ->willReturn('strategy');
        $sessionTokenMock
            ->expects($this->once())
            ->method('getScoringStrategySettings')
            ->willReturn(['settings' => 'settings']);

        $sessionTokenMock
            ->expects($this->once())
            ->method('isAdministrative')
            ->willReturn(false);

        $this->sessionTokenRepositoryMock
            ->expects(self::once())
            ->method('findSessionTokenByUserIdAndTenantId')
            ->with('username-1', 'tenant-1')
            ->willReturn($sessionTokenMock);

        $deliveryExecutionScoringMock =  $this->createMock(DeliveryExecutionScoring::class);

        $this->deliveryExecutionScoringRepositoryMock
            ->method('findByTaoDeliveryExecutionIdsAndUserId')
            ->with(['delivery-execution-1'], 'username-1', false)
            ->willReturn([$deliveryExecutionScoringMock]);

        $this->loggerMock
            ->expects(self::exactly(3))
            ->method('info')
            ->withConsecutive(
                ['[T:tenant-1] Submitting 1 tasks of deliveryExecutionId delivery-execution-1', []],
                ['[T:tenant-1] Results of scoring 1 tasks were successfully sent to the scoring service', []],
                ['[T:tenant-1] Tasks statuses updated', []],
            );

        $result = $this->taskSubmitter->submitTasksOfUserLti($userMock, 'score', 'tenant-1');

        self::assertInstanceOf(TaskCollection::class, $result);
        self::assertCount(1, $result);
        self::assertSame($taskMock, $result->first());
    }
}
