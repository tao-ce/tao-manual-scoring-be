<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Event;

use App\Domain\Entity\Task;
use App\Domain\Message\Event\LtiTasksCreatedEvent;
use App\Domain\ValueObject\Id\SessionTokenId;
use App\Repository\SessionTokenRepository;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\ItemAttemptCreator;
use App\Tests\Service\Entity\ItemCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

final class LtiTasksCreatedEventHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private MessageBusInterface $messageBus;
    private SessionTokenCreator $sessionTokenCreator;
    private SessionTokenRepository $sessionTokenRepository;
    private TaskCreator $taskCreator;
    private ItemCreator $itemCreator;
    private ItemAttemptCreator $itemAttemptCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get('messenger.bus.default');
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);
        $this->sessionTokenRepository = static::getContainer()->get(SessionTokenRepository::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->itemCreator = static::getContainer()->get(ItemCreator::class);
        $this->itemAttemptCreator = static::getContainer()->get(ItemAttemptCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();
    }

    protected function tearDown(): void
    {
        $this->taskCreator->setTargetUser(null);
        $this->taskCreator->setSessionTokenId(null);
        parent::tearDown();
    }

    public function testSessionTokenNotFoundThrowsException(): void
    {
        $this->expectException(HandlerFailedException::class);

        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent(new SessionTokenId('non-existent-session-token-id'))
        );
    }

    public function testItUpdatesSessionTokenWithFirstTaskId(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->sessionTokenCreator->create($user, ['mode' => 'item']);
        $this->entityManager->flush();

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $task = $this->taskCreator->createTask($itemAttempt, 'scoring', Task::STATUS_UNSCORED);
        $this->entityManager->flush();

        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent($sessionToken->getId())
        );

        $this->entityManager->clear();

        $updatedSessionToken = $this->sessionTokenRepository->findById($sessionToken->getId());
        $data = $updatedSessionToken->getData();

        self::assertArrayHasKey('taskId', $data);
        self::assertSame($task->getId()->asString(), $data['taskId']);
        self::assertArrayHasKey('internalDeliveryId', $data);
    }

    public function testNoTasksFoundDoesNotThrowException(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, ['mode' => 'item']);
        $this->entityManager->flush();

        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent($sessionToken->getId())
        );

        $this->entityManager->clear();
        $updatedSessionToken = $this->sessionTokenRepository->findById($sessionToken->getId());
        $data = $updatedSessionToken->getData();

        self::assertArrayNotHasKey('taskId', $data);
    }
}
