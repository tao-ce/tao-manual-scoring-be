<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Service;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\SessionToken;
use App\Domain\Entity\User;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\TaskType;
use App\Lti\Exception\LtiTasksCreatorException;
use App\Lti\Service\LtiTasksCreator;
use App\Repository\ItemAttemptRepository;
use App\Repository\TaskRepository;
use PHPUnit\Framework\TestCase;

final class LtiTasksCreatorTest extends TestCase
{
    private ItemAttemptRepository $itemAttemptRepository;
    private TaskRepository $taskRepository;
    private SessionToken $sessionTokenMock;
    private User $userMock;

    private LtiTasksCreator $ltiTasksCreator;

    protected function setUp(): void
    {
        $this->itemAttemptRepository = $this->createMock(ItemAttemptRepository::class);
        $this->taskRepository = $this->createMock(TaskRepository::class);

        $this->ltiTasksCreator = new LtiTasksCreator(
            $this->itemAttemptRepository,
            $this->taskRepository
        );

        $this->sessionTokenMock = $this->createMock(SessionToken::class);
        $this->userMock = $this->createMock(User::class);
    }

    public function testCreateFromToken(): void
    {
        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['testTakerIds', ['test-taker-one']],
                ['deliveryIds', 'delivery-id']
            ]);
        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');

        $this->assertInstanceOf(
            CreateLtiTasksCommand::class,
            $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock)
        );
    }

    public function testCreateFromTokenWithDeliveries(): void
    {

        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');

        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['testTakerIds', ['test-taker-one']],
                ['deliveryIds', ['delivery-one']]
            ]);

        $createLtiTasksCommand = $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock);

        self::assertSame('tenant-id', $createLtiTasksCommand->getTenantId());
        self::assertSame([], $createLtiTasksCommand->getItemAttemptIds());
        self::assertSame('', $createLtiTasksCommand->getSessionId()->asString());
    }
    
    public function testCreateFromTokenWithDeliveryExecutionIds(): void
    {
        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');
        
        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['deliveryExecutionIds', ['tao-delivery-execution-id-one']],
            ]);
        
        $itemMock = $this->createMock(Item::class);
        $itemMock->method('getTaoDeliveryId')->willReturn('taoDeliveryIdOne');
        
        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getItem')->willReturn($itemMock);
        $itemAttemptMock->method('getTaoTestTakerId')->willReturn('test-taker-one');
        
        $itemAttemptsCollectionMock = $this->createMock(ItemAttemptCollection::class);
        $itemAttemptsCollectionMock->method('toArray')->willReturn([$itemAttemptMock]);
        
        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionIdsAndTenant')
            ->willReturn($itemAttemptsCollectionMock);

        $createLtiTasksCommand = $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock, $this->userMock);

        self::assertSame('tenant-id', $createLtiTasksCommand->getTenantId());
        self::assertSame([], $createLtiTasksCommand->getItemAttemptIds());
        self::assertSame('', $createLtiTasksCommand->getSessionId()->asString());
    }
    
    public function testCreateFromTokenWithDeliveryExecutionId(): void
    {
        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');
        
        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['deliveryExecutionIds', ['tao-delivery-execution-id-one']],
            ]);

        $itemMock = $this->createMock(Item::class);
        $itemMock->method('getTaoDeliveryId')->willReturn('tao-delivery-id-one');
        
        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getItem')->willReturn($itemMock);
        $itemAttemptMock->method('getTaoTestTakerId')->willReturn('test-taker-one');
        
        $itemAttemptsCollectionMock = $this->createMock(ItemAttemptCollection::class);
        $itemAttemptsCollectionMock->method('toArray')->willReturn([$itemAttemptMock]);

        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionIdsAndTenant')
            ->willReturn($itemAttemptsCollectionMock);

        $createLtiTasksCommand = $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock);
        
        self::assertSame('tenant-id', $createLtiTasksCommand->getTenantId());
        self::assertSame([], $createLtiTasksCommand->getItemAttemptIds());
        self::assertSame('', $createLtiTasksCommand->getSessionId()->asString());
    }

    public function testCreateFromTokenWithNumericDeliveryId(): void {
        // Check, that there will be no TypeError when delivery id is number only

        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['testTakerIds', ['test-taker-one']],
                ['deliveryIds', [1234567890]]
            ]);

        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');
        $createLtiTasksCommand = $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock);

        self::assertInstanceOf(CreateLtiTasksCommand::class, $createLtiTasksCommand);
    }

    public function testCreateReviewTasksFromTokenWithDeliveryExecutionIdWillThrowExceptionOnReviewerIsScorer(): void
    {
        $this->sessionTokenMock->method('getTenantId')->willReturn('tenant-id');

        $this->sessionTokenMock
            ->method('getDatum')
            ->willReturnMap([
                ['isReview', true],
                ['deliveryExecutionIds', ['tao-delivery-execution-id-one']],
            ]);

        $this->sessionTokenMock->method('getUserId')->willReturn('user-id');

        $itemAttemptMock = $this->createMock(ItemAttempt::class);

        $itemAttemptsCollectionMock = $this->createMock(ItemAttemptCollection::class);
        $itemAttemptsCollectionMock->method('toArray')->willReturn([$itemAttemptMock]);
        $itemAttemptsCollectionMock->method('getItemAttemptIds')->willReturn(['item_attempt_id']);

        $this->itemAttemptRepository
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionIdsAndTenant')
            ->willReturn($itemAttemptsCollectionMock);

        $this->taskRepository
            ->expects(self::once())
            ->method('countAllByItemAttemptsAndUserIdAndTaskType')
            ->with($itemAttemptsCollectionMock, 'user-id', TaskType::scoring())
            ->willReturn(1);

        $this->expectException(LtiTasksCreatorException::class);

        $this->ltiTasksCreator->createFromSessionToken($this->sessionTokenMock);
    }
}
