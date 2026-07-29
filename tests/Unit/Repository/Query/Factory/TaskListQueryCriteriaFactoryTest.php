<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Repository\Query\Factory;

use App\Domain\Entity\Task;
use App\Domain\Entity\User;
use App\Domain\Exception\TaskNotFoundException;
use App\Domain\ValueObject\Id\TaskId;
use App\Repository\Query\Exception\QueryCriteriaException;
use App\Repository\Query\Factory\TaskListQueryCriteriaFactory;
use App\Repository\Query\Parameter\MixedParameter;
use App\Repository\TaskRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Security;

final class TaskListQueryCriteriaFactoryTest extends TestCase
{
    private const QUERY_PARAMETER_SORTED_BY = 'sortedBy';
    private const QUERY_PARAMETER_LIMIT = 'limit';
    private const QUERY_PARAMETER_OFFSET = 'offset';
    private const QUERY_PARAMETER_SELECTED_TASK_ID = 'selectedTaskId';
    private const QUERY_PARAMETER_SCOPE = 'scope';

    private MockObject|Security $securityMock;
    private MockObject|TaskRepository $taskRepositoryMock;
    private MockObject|LoggerInterface $loggerMock;
    private TaskListQueryCriteriaFactory $subject;

    protected function setUp(): void
    {
        $this->securityMock = $this->createMock(Security::class);
        $this->taskRepositoryMock = $this->createMock(TaskRepository::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);
        $this->subject = new TaskListQueryCriteriaFactory(
            $this->securityMock,
            $this->taskRepositoryMock,
            $this->loggerMock
        );
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testCreate(): void
    {
        $userMock = $this->createMock(User::class);

        $this->securityMock
            ->expects(self::once())
            ->method('getUser')
            ->willReturn($userMock);

        $this->taskRepositoryMock
            ->expects(self::never())
            ->method('findById');

        $this->loggerMock
            ->expects(self::never())
            ->method('debug');

        $queryCriteria = $this->subject->create('tenant-1');

        self::assertSame('tenant-1', $queryCriteria->getTenantId());
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testFromRequest(): void
    {
        $userMock = $this->createMock(User::class);

        $this->securityMock
            ->expects(self::once())
            ->method('getUser')
            ->willReturn($userMock);

        $taskStub = $this->createStub(Task::class);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willReturn($taskStub);

        $this->loggerMock
            ->expects(self::never())
            ->method('debug');

        $queryCriteria = $this->subject->fromRequest(
            new Request([
                self::QUERY_PARAMETER_SORTED_BY => 'id',
                self::QUERY_PARAMETER_LIMIT => 1,
                self::QUERY_PARAMETER_OFFSET => 2,
                self::QUERY_PARAMETER_SELECTED_TASK_ID => '123',
                self::QUERY_PARAMETER_SCOPE => 'item',
            ]),
            'tenant-1'
        );

        self::assertSame(['t.id' => 'ASC'], $queryCriteria->getOrderingParameters());
        self::assertSame(1, $queryCriteria->getLimit());
        self::assertSame(2, $queryCriteria->getOffset());
        self::assertSame($taskStub, $queryCriteria->getTask());
    }

    /**
     * @throws QueryCriteriaException
     */
    public function testFromRequestTaskNotFound(): void
    {
        $userMock = $this->createMock(User::class);

        $this->securityMock
            ->expects(self::once())
            ->method('getUser')
            ->willReturn($userMock);

        $this->taskRepositoryMock
            ->expects(self::once())
            ->method('findById')
            ->willThrowException(new TaskNotFoundException());

        $this->loggerMock
            ->expects(self::once())
            ->method('debug')
            ->with('Selected task not found', self::anything());

        $queryCriteria = $this->subject->fromRequest(
            new Request([
                self::QUERY_PARAMETER_SELECTED_TASK_ID => '123',
                self::QUERY_PARAMETER_SCOPE => 'item'
            ]),
            'tenant-1'
        );

        self::assertNull($queryCriteria->getTask());
    }

    public function testFromRequestNotAuthenticated(): void
    {
        $this->expectException(QueryCriteriaException::class);
        $this->expectExceptionMessage('Not authenticated');

        $this->securityMock
            ->expects(self::once())
            ->method('getUser')
            ->willReturn(null);

        $this->taskRepositoryMock
            ->expects(self::never())
            ->method('findById');

        self::assertNull($this->subject->fromRequest(new Request([]), 'tenant-1')->getTask());
    }
}
