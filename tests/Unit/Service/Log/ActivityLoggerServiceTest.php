<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Log;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\DeliveryExecutionScoring;
use App\Domain\Entity\Task;
use App\Domain\Exception\DeliveryExecutionScoringNotFoundException;
use App\Domain\Message\Event\ActivityLogEvent;
use App\Domain\ValueObject\Id\TaskId;
use App\Model\TaskScore\TaskScoreCollection;
use App\Repository\DeliveryExecutionScoringRepository;
use App\Repository\TaskRepository;
use App\Service\Log\ActivityLoggerService;
use App\Service\User\TenantConfigurationProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class ActivityLoggerServiceTest extends TestCase
{
    private MessageBusInterface&MockObject $messageBus;
    private TaskRepository&MockObject $taskRepository;
    private DeliveryExecutionScoringRepository&MockObject $deliveryExecutionScoringRepository;
    private TenantConfigurationProvider&MockObject $tenantConfigurationProvider;
    private LoggerInterface&MockObject $logger;
    private ActivityLoggerService $service;

    protected function setUp(): void
    {
        $this->messageBus = $this->createMock(MessageBusInterface::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->deliveryExecutionScoringRepository = $this->createMock(DeliveryExecutionScoringRepository::class);
        $this->tenantConfigurationProvider = $this->createMock(TenantConfigurationProvider::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->service = new ActivityLoggerService(
            $this->messageBus,
            $this->taskRepository,
            $this->deliveryExecutionScoringRepository,
            $this->tenantConfigurationProvider,
            $this->logger
        );
    }

    public function testLogTasksActionReturnsEarlyWhenActivityLogDisabled(): void
    {
        $this->tenantConfigurationProvider
            ->expects($this->once())
            ->method('getFlag')
            ->with('tenant-id', TenantConfigurationProvider::PARAM_IS_ACTIVITY_LOG_ENABLED, false)
            ->willReturn(false);

        $this->messageBus->expects($this->never())->method('dispatch');

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id',
            $this->createTaskMock()
        );
    }

    public function testLogTasksActionReturnsEarlyWhenNoTasksProvided(): void
    {
        $this->tenantConfigurationProvider
            ->method('getFlag')
            ->willReturn(true);

        $this->messageBus->expects($this->never())->method('dispatch');

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id'
        );
    }

    public function testLogTasksActionDispatchesEventForEachTask(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task1 = $this->createTaskMock('task-1', 'tenant-1');
        $task2 = $this->createTaskMock('task-2', 'tenant-1');

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock();
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$task1, $task2]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(false);

        $this->messageBus
            ->expects($this->exactly(2))
            ->method('dispatch')
            ->with($this->isInstanceOf(ActivityLogEvent::class))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-1',
            $task1,
            $task2
        );
    }

    public function testLogTasksActionPrefixesActionWithAdminWhenAdministrative(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMock();
        $this->setupRepositoriesForTask($task);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                return $event->getAction() === 'admin_update';
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            true,
            'tenant-id',
            $task
        );
    }

    public function testLogTasksActionHandlesDeliveryExecutionScoringNotFoundException(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMock();

        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willThrowException(DeliveryExecutionScoringNotFoundException::fromFindByTaoDeliveryExecutionIdAndUserId('des-id', 'user-id'));

        $taskCollection = new TaskCollection([$task]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(false);

        $this->logger->expects($this->never())->method('error');

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id',
            $task
        );
    }


    public function testLogTasksActionSetsFinallyMarkedAsSuspiciousWhenAllTasksScoredAndMarkedSuspicious(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $scoredTask = $this->createTaskMock('task-1', 'tenant-1', Task::STATUS_SCORED);

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock(
            isSuspicious: true,
            hasNotEnoughBasis: false
        );
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$scoredTask]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(true);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return $data['isFinallyMarkedAsSuspiciousOfCheating'] === true;
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_SUBMIT,
            'user-id',
            false,
            'tenant-id',
            $scoredTask
        );
    }

    public function testLogTasksActionSetsFinallyMarkedAsSuspiciousWhenAdministrative(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $scoredTask = $this->createTaskMock('task-1', 'tenant-1', Task::STATUS_SCORED);

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock(isSuspicious: true);
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$scoredTask]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return $data['isFinallyMarkedAsSuspiciousOfCheating'] === true;
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_SUBMIT,
            'user-id',
            true,
            'tenant-id',
            $scoredTask
        );
    }

    public function testLogTasksActionSetsFinallyMarkedAsSuspiciousWhenNotEnoughBasisForAssessment(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $unscoredTask = $this->createTaskMock('task-1', 'tenant-1', Task::STATUS_UNSCORED);

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock(
            isSuspicious: true,
            hasNotEnoughBasis: true
        );
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$unscoredTask]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(true);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return $data['isFinallyMarkedAsSuspiciousOfCheating'] === true
                    && $data['isNotEnoughBasisForAssessment'] === true;
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_SUBMIT,
            'user-id',
            false,
            'tenant-id',
            $unscoredTask
        );
    }

    public function testLogTaskError(): void
    {
        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                return $event->getAction() === ActivityLoggerService::ACTION_ERROR
                    && $event->getSuccess() === false
                    && $event->getErrorDetails() === 'Something went wrong'
                    && $event->getEntityType() === ActivityLoggerService::ENTITY_TYPE_TASK
                    && $event->isPersonalData() === true;
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTaskError(
            userId: 'user-id',
            tenantId: 'tenant-id',
            errorDetails: 'Something went wrong'
        );
    }

    public function testLogCatchesExceptionAndLogsError(): void
    {
        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->willThrowException(new \RuntimeException('Dispatch failed'));

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with('An error occurred while logging activity. Error message: "Dispatch failed".');

        $this->service->logTaskError(
            userId: 'user-id',
            tenantId: 'tenant-id',
            errorDetails: 'Test error'
        );
    }

    public function testLogTasksActionWithoutDeliveryExecutionScoring(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMock();

        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willThrowException(DeliveryExecutionScoringNotFoundException::fromFindByTaoDeliveryExecutionIdAndUserId('des-id', 'user-id'));

        $taskCollection = new TaskCollection([$task]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(false);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return !isset($data['isSuspiciousOfCheating'])
                    && !isset($data['isNotEnoughBasisForAssessment']);
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id',
            $task
        );
    }

    public function testLogTasksActionIncludesAllTaskDataInEvent(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMockWithNote('task-id', 'tenant-id', Task::STATUS_SCORED, true, 'Test note');

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock(
            isSuspicious: true,
            suspiciousNote: 'Suspicious note',
            hasNotEnoughBasis: true,
            notEnoughBasisNote: 'Assessment note'
        );
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$task]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(true);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return $data['deliveryExecutionId'] === 'des-id'
                    && $data['taskStatus'] === Task::STATUS_SCORED
                    && $data['note'] === 'Test note'
                    && $data['isAdministrative'] === false
                    && $data['isAppeal'] === true
                    && $data['isSuspiciousOfCheating'] === true
                    && $data['suspiciousNote'] === 'Suspicious note'
                    && $data['isNotEnoughBasisForAssessment'] === true
                    && $data['notEnoughBasisForAssessmentNote'] === 'Assessment note';
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_SUBMIT,
            'user-id',
            false,
            'tenant-id',
            $task
        );
    }

    public function testLogTasksActionLogsErrorWhenGetDeliveryExecutionScoringThrowsException(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMock();

        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willThrowException(new \RuntimeException('Database error'));

        $taskCollection = new TaskCollection([$task]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(false);

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with($this->stringContains('An error occurred while getting delivery execution scoring'));

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id',
            $task
        );
    }

    public function testLogTasksActionLogsErrorWhenIsFinallyMarkedAsSuspiciousThrowsException(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $task = $this->createTaskMock();
        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock();

        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willThrowException(new \RuntimeException('Repository error'));

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with($this->stringContains('An error occurred while checking if the task is finally marked as suspicious'));

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_UPDATE,
            'user-id',
            false,
            'tenant-id',
            $task
        );
    }

    public function testLogTasksActionReturnsFalseForSuspiciousWhenNotAllTasksScored(): void
    {
        $this->tenantConfigurationProvider->method('getFlag')->willReturn(true);

        $unscoredTask = $this->createTaskMock('task-1', 'tenant-1', Task::STATUS_UNSCORED);

        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock(
            isSuspicious: true,
            hasNotEnoughBasis: false
        );
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$unscoredTask, $this->createTaskMock('task-2', 'tenant-1', Task::STATUS_SCORED)]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(true);

        $this->messageBus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(function (ActivityLogEvent $event): bool {
                $data = json_decode($event->getData(), true);
                return $data['isFinallyMarkedAsSuspiciousOfCheating'] === false;
            }))
            ->willReturn(new Envelope(new stdClass()));

        $this->service->logTasksAction(
            ActivityLoggerService::ACTION_SUBMIT,
            'user-id',
            false,
            'tenant-id',
            $unscoredTask
        );
    }

    private function createTaskMock(
        string $taskId = 'task-id',
        string $tenantId = 'tenant-id',
        string $status = Task::STATUS_UNSCORED,
        bool $isAppeal = false
    ): Task&MockObject {
        return $this->createTaskMockWithNote($taskId, $tenantId, $status, $isAppeal, null);
    }

    private function createTaskMockWithNote(
        string $taskId,
        string $tenantId,
        string $status,
        bool $isAppeal,
        ?string $note
    ): Task&MockObject {
        $task = $this->createMock(Task::class);

        $taskIdMock = $this->createMock(TaskId::class);
        $taskIdMock->method('asString')->willReturn($taskId);

        $task->method('getId')->willReturn($taskIdMock);
        $task->method('getTenantId')->willReturn($tenantId);
        $task->method('getTaoDeliveryExecutionId')->willReturn('des-id');
        $task->method('getStatus')->willReturn($status);
        $task->method('isAppeal')->willReturn($isAppeal);
        $task->method('getNote')->willReturn($note);
        $task->method('getTaskScores')->willReturn(new TaskScoreCollection());

        return $task;
    }

    private function createDeliveryExecutionScoringMock(
        bool $isSuspicious = false,
        ?string $suspiciousNote = null,
        bool $hasNotEnoughBasis = false,
        ?string $notEnoughBasisNote = null
    ): DeliveryExecutionScoring&MockObject {
        $scoring = $this->createMock(DeliveryExecutionScoring::class);
        $scoring->method('isSuspicious')->willReturn($isSuspicious);
        $scoring->method('getSuspiciousNote')->willReturn($suspiciousNote);
        $scoring->method('hasNotEnoughBasisForAssessment')->willReturn($hasNotEnoughBasis);
        $scoring->method('getNotEnoughBasisForAssessmentNote')->willReturn($notEnoughBasisNote);

        return $scoring;
    }

    private function setupRepositoriesForTask(Task $task): void
    {
        $deliveryExecutionScoring = $this->createDeliveryExecutionScoringMock();
        $this->deliveryExecutionScoringRepository
            ->method('findByTaoDeliveryExecutionIdAndUserId')
            ->willReturn($deliveryExecutionScoring);

        $taskCollection = new TaskCollection([$task]);
        $this->taskRepository
            ->method('getAssigneeTasksWithUserLti')
            ->willReturn($taskCollection);

        $this->deliveryExecutionScoringRepository
            ->method('isFinallyMarkAsSuspiciousOfCheating')
            ->willReturn(false);
    }
}
