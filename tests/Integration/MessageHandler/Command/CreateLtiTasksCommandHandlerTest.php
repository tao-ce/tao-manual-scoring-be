<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command;

use App\Domain\Entity\Task;
use App\Domain\Message\Command\CreateLtiTasksCommand;
use App\Domain\ValueObject\Id\ItemAttemptId;
use App\Repository\TaskRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class CreateLtiTasksCommandHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private MessageBusInterface $messageBus;
    private SessionTokenCreator $sessionTokenCreator;
    private TaskRepository $taskRepository;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get('messenger.bus.default');
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);
        $this->taskRepository = static::getContainer()->get(TaskRepository::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();
    }

    public function testItCreatesTasksFromItemAttempts(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_1_REF)],
        ]);
        $this->entityManager->flush();

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $command = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken->getId(),
            false
        );
        $command->setItemAttemptIds([new ItemAttemptId($itemAttempt->getId()->asString())]);

        $this->messageBus->dispatch($command);

        $tasks = $this->taskRepository->findBy(['sessionTokenId' => $sessionToken->getId()->asString()]);
        self::assertCount(1, $tasks);
        self::assertSame(Task::STATUS_UNSCORED, $tasks[0]->getStatus());
    }

    public function testItCreatesReviewTasksWhenIsReviewIsTrue(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_1_REF)],
        ]);
        $this->entityManager->flush();

        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I2_ITEM_ATTEMPT_1_REF);

        $command = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken->getId(),
            true
        );
        $command->setItemAttemptIds([new ItemAttemptId($itemAttempt->getId()->asString())]);

        $this->messageBus->dispatch($command);

        $tasks = $this->taskRepository->findBy(['sessionTokenId' => $sessionToken->getId()->asString()]);
        self::assertCount(1, $tasks);
        self::assertTrue($tasks[0]->isReview());
    }

    public function testItCreatesMultipleTasksFromMultipleItemAttempts(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_1_REF)],
        ]);
        $this->entityManager->flush();

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I5_ITEM_ATTEMPT_1_REF);
        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I6_ITEM_ATTEMPT_1_REF);

        $command = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken->getId(),
            false
        );
        $command->setItemAttemptIds([
            new ItemAttemptId($itemAttempt1->getId()->asString()),
            new ItemAttemptId($itemAttempt2->getId()->asString()),
        ]);

        $this->messageBus->dispatch($command);

        $tasks = $this->taskRepository->findBy(['sessionTokenId' => $sessionToken->getId()->asString()]);
        self::assertCount(2, $tasks);
    }

    public function testItRespectsScoringLimit(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $sessionToken = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_2_REF)],
            'scoringLimit' => 1,
        ]);
        $this->entityManager->flush();

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I2_ITEM_ATTEMPT_1_REF);
        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I3_ITEM_ATTEMPT_1_REF);
        $itemAttempt3 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I4_ITEM_ATTEMPT_1_REF);

        $command = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken->getId(),
            false
        );
        $command->setItemAttemptIds([
            new ItemAttemptId($itemAttempt1->getId()->asString()),
            new ItemAttemptId($itemAttempt2->getId()->asString()),
            new ItemAttemptId($itemAttempt3->getId()->asString()),
        ]);

        $this->messageBus->dispatch($command);

        $tasks = $this->taskRepository->findBy(['sessionTokenId' => $sessionToken->getId()->asString()]);
        self::assertCount(1, $tasks);
    }

    public function testItReopensExistingTasksForSameUserAndItemAttempt(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I5_ITEM_ATTEMPT_1_REF);

        $sessionToken1 = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_2_REF)],
        ]);
        $this->entityManager->flush();

        $command1 = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken1->getId(),
            false
        );
        $command1->setItemAttemptIds([new ItemAttemptId($itemAttempt->getId()->asString())]);
        $this->messageBus->dispatch($command1);

        $tasksAfterFirstCommand = $this->taskRepository->findBy(['userId' => $user->getUsername()]);
        self::assertCount(1, $tasksAfterFirstCommand);
        $originalTaskId = $tasksAfterFirstCommand[0]->getId();

        $sessionToken2 = $this->sessionTokenCreator->create($user, [
            'scoringMode' => 'item',
            'deliveryIds' => [DeliveriesFixture::getTaoDeliveryIdFromReference(DeliveriesFixture::T1_DELIVERY_2_REF)],
        ]);
        $this->entityManager->flush();

        $command2 = new CreateLtiTasksCommand(
            'tenant-1',
            $sessionToken2->getId(),
            false
        );
        $command2->setItemAttemptIds([new ItemAttemptId($itemAttempt->getId()->asString())]);
        $this->messageBus->dispatch($command2);

        $this->entityManager->clear();

        $tasksAfterSecondCommand = $this->taskRepository->findBy(['userId' => $user->getUsername()]);
        self::assertCount(1, $tasksAfterSecondCommand);
        self::assertSame($originalTaskId->asString(), $tasksAfterSecondCommand[0]->getId()->asString());
        self::assertSame($sessionToken2->getId()->asString(), $tasksAfterSecondCommand[0]->getSessionTokenId());
    }
}
