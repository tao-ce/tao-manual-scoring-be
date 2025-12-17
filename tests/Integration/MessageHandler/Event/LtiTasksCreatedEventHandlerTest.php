<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Event;

use App\Domain\Entity\User;
use App\Domain\Message\Event\LtiTasksCreatedEvent;
use App\Domain\ValueObject\TaskType;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\MessageBus;

class LtiTasksCreatedEventHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private MessageBus $messageBus;
    private EnrollmentCreator $enrollmentCreator;
    private DeliveryToScoringProjectLinker $deliveryToScoringProjectLinker;
    private TaskCreator $taskCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get('messenger.bus.default');
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @throws ReflectionException
     */
    public function testTasksAssignedAndSessionTokenUpdatedWithLti()
    {
        $this->deliveryToScoringProjectLinker->linkDelivery(
            $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
            ($scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF))
        );

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $user->setRoles([User::ROLE_LTI_USER]);

        $enrollment = $this->enrollmentCreator->enrollUser($user, $scoringProject);

        $tasks = $this->taskCreator->createTasks(
            3,
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
            TaskType::scoring()->asString(),
            $enrollment
        );

        $sessionToken = $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['foo' => 'bar']
        );

        self::assertSame(['foo' => 'bar'], $sessionToken->getData());

        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent([$enrollment->getId()->asString()])
        );

        $this->entityManager->refresh($sessionToken);

        $data = $sessionToken->getData();
        self::assertArrayHasKey('internalDeliveryId', $data);
        self::assertSame($tasks[0]->getDelivery()->getId()->asString(), $data['internalDeliveryId']);
        self::assertArrayHasKey('taskId', $data);
        self::assertSame($tasks[0]->getId()->asString(), $data['taskId']);
    }

    /**
     * @throws ReflectionException
     */
    public function testTasksAssignedAndSessionTokenUpdated()
    {
        $this->deliveryToScoringProjectLinker->linkDelivery(
            $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF),
            ($scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF))
        );

        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject
        );

        $tasks = $this->taskCreator->createTasks(
            3,
            $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
            TaskType::scoring()->asString(),
            $enrollment
        );

        $sessionToken = $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['foo' => 'bar']
        );

        self::assertSame(['foo' => 'bar'], $sessionToken->getData());

        $this->messageBus->dispatch(
            new LtiTasksCreatedEvent([$enrollment->getId()->asString()])
        );

        $this->entityManager->refresh($sessionToken);

        $data = $sessionToken->getData();
        self::assertArrayHasKey('internalDeliveryId', $data);
        self::assertSame($tasks[0]->getDelivery()->getId()->asString(), $data['internalDeliveryId']);
        self::assertArrayHasKey('taskId', $data);
        self::assertSame($tasks[0]->getId()->asString(), $data['taskId']);
    }
}
