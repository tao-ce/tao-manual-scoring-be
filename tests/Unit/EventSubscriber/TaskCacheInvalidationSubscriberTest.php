<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\Domain\Entity\Task;
use App\Domain\Entity\TaskScore;
use App\Domain\Entity\User;
use App\Domain\ValueObject\Id\UserId;
use App\EventSubscriber\TaskCacheInvalidationSubscriber;
use App\Generator\DoctrineQueryCacheKeyGenerator;
use Doctrine\Common\Cache\Cache;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;

class TaskCacheInvalidationSubscriberTest extends TestCase
{
    /** @var TaskCacheInvalidationSubscriber */
    private $subject;

    protected function setUp(): void
    {
        $cacheKeyGeneratorMock = $this->createMock(DoctrineQueryCacheKeyGenerator::class);
        $cacheKeyGeneratorMock
            ->method('generate')
            ->willReturnCallback(
                static function (string $repositoryName, string $functionName, $suffix): string {
                    return sprintf('%s.%s.%s', $repositoryName, $functionName, $suffix);
                }
            );

        $this->subject = new TaskCacheInvalidationSubscriber($cacheKeyGeneratorMock);
    }

    public function testGetSubscribedEvents(): void
    {
        $this->assertSame([Events::onFlush], $this->subject->getSubscribedEvents());
    }

    public function testOnFlushWithoutEntities(): void
    {
        $cacheMock = $this->createMock(Cache::class);
        $onFlushEventArgs = $this->getOnFlushEventArgsMock(0, $cacheMock);

        $cacheMock
            ->expects($this->never())
            ->method('delete');

        $this->subject->onFlush($onFlushEventArgs);
    }

    public function testOnFlushWithInserts(): void
    {
        $cacheMock = $this->createMock(Cache::class);
        $onFlushEventArgs = $this->getOnFlushEventArgsMock(
            1,
            $cacheMock,
            [$this->getTaskMock(), null, new stdClass()]
        );

        $cacheMock
            ->expects(self::exactly(1))
            ->method('delete')
            ->with('TaskRepository.getOrderedTasksForUser.12345');

        $this->subject->onFlush($onFlushEventArgs);
    }

    public function testOnFlushWithUpdates(): void
    {
        $cacheMock = $this->createMock(Cache::class);
        $onFlushEventArgs = $this->getOnFlushEventArgsMock(1, $cacheMock, [], [$this->getTaskMock(), new stdClass()]);

        $cacheMock
            ->expects($this->exactly(1))
            ->method('delete')
            ->with('TaskRepository.getOrderedTasksForUser.12345');

        $this->subject->onFlush($onFlushEventArgs);
    }

    public function testOnFlushWithDeletes(): void
    {
        $cacheMock = $this->createMock(Cache::class);
        $onFlushEventArgs = $this->getOnFlushEventArgsMock(1, $cacheMock, [], [], [$this->getTaskMock(), new stdClass()]);

        $cacheMock
            ->expects($this->exactly(1))
            ->method('delete')
            ->with('TaskRepository.getOrderedTasksForUser.12345');

        $this->subject->onFlush($onFlushEventArgs);
    }

    private function getOnFlushEventArgsMock(
        int $expectedConfigurationCalls,
        Cache $resultCacheImplementation = null,
        array $scheduledEntityInsertions = [],
        array $scheduledEntityUpdates = [],
        array $scheduledEntityDeletions = []
    ): OnFlushEventArgs {
        $unitOfWorkMock = $this->createMock(UnitOfWork::class);
        $unitOfWorkMock->expects($this->once())->method('getScheduledEntityInsertions')->willReturn($scheduledEntityInsertions);
        $unitOfWorkMock->expects($this->once())->method('getScheduledEntityUpdates')->willReturn($scheduledEntityUpdates);
        $unitOfWorkMock->expects($this->once())->method('getScheduledEntityDeletions')->willReturn($scheduledEntityDeletions);

        $entityManagerMock = $this->createMock(EntityManagerInterface::class);
        $entityManagerMock->expects($this->once())->method('getUnitOfWork')->willReturn($unitOfWorkMock);

        $configurationMock = $this->createMock(Configuration::class);

        if (count(array_merge($scheduledEntityInsertions, $scheduledEntityUpdates, $scheduledEntityDeletions)) === 0) {
            $configurationMock->expects($this->never())->method('getResultCacheImpl');
        } else {
            $configurationMock->expects($this->exactly($expectedConfigurationCalls))->method('getResultCacheImpl')->willReturn($resultCacheImplementation);
            $entityManagerMock->expects($this->exactly($expectedConfigurationCalls))->method('getConfiguration')->willReturn($configurationMock);
        }

        $onFlushEventArgsMock = $this->createMock(OnFlushEventArgs::class);
        $onFlushEventArgsMock->expects($this->once())->method('getEntityManager')->willReturn($entityManagerMock);

        return $onFlushEventArgsMock;
    }

    private function getTaskMock(): Task
    {
        $userMock = $this->createMock(User::class);
        $userMock->expects(self::any())->method('getUserName')->willReturn('userName');

        $taskMock = $this->createMock(Task::class);
        $taskMock->expects(self::once())->method('getUserId')->willReturn('12345');

        return $taskMock;
    }
}
