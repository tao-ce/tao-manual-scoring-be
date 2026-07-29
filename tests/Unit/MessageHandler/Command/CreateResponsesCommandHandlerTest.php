<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler\Command;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Domain\Exception\TestAttemptNotFoundException;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Factory\MessageFactory;
use App\MessageHandler\Command\CreateResponsesCommandHandler;
use App\Repository\ItemAttemptRepository;
use App\Repository\TestAttemptRepository;
use App\Service\ItemAttempt\ItemAttemptCreator;
use App\Service\TestAttempt\TestAttemptCreator;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use PHPUnit\Util\Exception;
use Symfony\Component\Messenger\MessageBusInterface;
use Throwable;

final class CreateResponsesCommandHandlerTest extends AbstractCommandHandler
{
    private const TAO_DELIVERY_ID = 'deliveryId';
    private const TAO_DELIVERY_EXECUTION_ID = 'deliveryExecutionId';
    private const TEST_TAKER_ID = 'testTakerId';
    private const ENGINE_NAME = 'manual';
    private const TEST_TAKER_GROUP_ID = 'testTakerGroupId';
    private const RESPONSES = [];

    private ItemAttemptCreator $itemAttemptCreatorMock;
    private ItemAttemptRepository $itemAttemptRepositoryMock;
    private TestAttemptCreator $testAttemptCreatorMock;
    private TestAttemptRepository $testAttemptRepositoryMock;
    private MessageBusInterface $messageBusMock;
    private CreateResponsesCommandHandler $subject;

    private MessageFactory $messageFactoryMock;

    public function setUp(): void
    {
        parent::setUp();

        $this->itemAttemptRepositoryMock = $this->createMock(ItemAttemptRepository::class);
        $this->itemAttemptCreatorMock = $this->createMock(ItemAttemptCreator::class);
        $this->testAttemptRepositoryMock = $this->createMock(TestAttemptRepository::class);
        $this->testAttemptCreatorMock = $this->createMock(TestAttemptCreator::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);
        $this->messageFactoryMock = $this->createMock(MessageFactory::class);

        $this->subject = new CreateResponsesCommandHandler(
            $this->itemAttemptRepositoryMock,
            $this->testAttemptRepositoryMock,
            $this->itemAttemptCreatorMock,
            $this->testAttemptCreatorMock,
            $this->messageBusMock,
            $this->connectionMock,
            $this->loggerMock
        );
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testCreateResponsesHandlerForSuccess(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $this->testAttemptRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                TestAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock
            ->method('getId')
            ->willReturnOnConsecutiveCalls(
                new ItemAttemptId('1'),
                new ItemAttemptId('2'),
                new ItemAttemptId('3'),
                new ItemAttemptId('4'),
                new ItemAttemptId('5')
            );

        $this->itemAttemptCreatorMock
            ->expects(self::once())
            ->method('create')
            ->willReturn(new ItemAttemptCollection([$itemAttemptMock]));

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testHandlingTerminatedOnAttemptOfDuplicateResponseProcessing(): void
    {
        $expectedMsg = sprintf(
            'Attempt of duplicate processing attempt 1 of delivery execution with TAO ID "%s"',
            self::TAO_DELIVERY_EXECUTION_ID
        );
        $this->expectHandlingWillBeTerminated($expectedMsg, false);

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testHandlingTerminatedIfDeliveryDoesNotExist(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $this->testAttemptRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                TestAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testHandlingTerminatedOnDeliveryFetchingError(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                ItemAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $this->testAttemptRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                TestAttemptNotFoundException::fromFindByTaoDeliveryExecutionId(self::TAO_DELIVERY_EXECUTION_ID, 1)
            );

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testHandlingTerminatedOnErrorDuringCreatingItemAttempts(): void
    {
        $expectedMsg = 'Error happened during Item Attempt entities creation: something went wrong';
        $this->expectHandlingWillBeTerminated($expectedMsg);

        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                new ItemAttemptNotFoundException()
            );

        $this->testAttemptRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                new TestAttemptNotFoundException()
            );

        $this->itemAttemptCreatorMock
            ->expects(self::once())
            ->method('create')
            ->willThrowException(new Exception('something went wrong'));

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    public function testItDoesNotTriggerTaskCreationIfDeliveryIsNotLinkedToSp(): void
    {
        $this->itemAttemptRepositoryMock
            ->expects(self::once())
            ->method('findAllByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                new ItemAttemptNotFoundException()
            );

        $this->testAttemptRepositoryMock
            ->expects(self::once())
            ->method('findByTaoDeliveryExecutionId')
            ->with(self::TAO_DELIVERY_EXECUTION_ID)
            ->willThrowException(
                new TestAttemptNotFoundException()
            );

        $this->handleMessage();
    }

    /**
     * @throws Throwable
     * @throws \Doctrine\DBAL\Exception
     */
    protected function handleMessage(array $arguments = []): void
    {
        if (!count($arguments)) {
            $arguments = [
                self::TENANT_ID,
                self::TAO_DELIVERY_ID,
                self::TAO_DELIVERY_EXECUTION_ID,
                self::TEST_TAKER_ID,
                self::ENGINE_NAME,
                self::TEST_TAKER_GROUP_ID,
                self::RESPONSES,
                []
            ];
        }

        $message = new CreateResponsesCommand(...$arguments);
        $this->subject->__invoke($message);
    }
}
