<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command;

use App\Domain\Entity\Task;
use App\Domain\Message\Command\CreateLtiTasksCommand;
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

final class CreateLtiTasksCommandHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private MessageBus $messageBus;
    private DeliveryToScoringProjectLinker $deliveryToScoringProjectLinker;
    private EnrollmentCreator $enrollmentCreator;
    private SessionTokenCreator $sessionTokenCreator;
    private TaskCreator $taskCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get('messenger.bus.default');
        $this->deliveryToScoringProjectLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @throws \ReflectionException
     */
    public function testNoTasks()
    {
        $firstDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $secondDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);
        $firstScoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $secondScoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_2_REF);

        $this->deliveryToScoringProjectLinker->linkDelivery($firstDelivery, $firstScoringProject);
        $this->deliveryToScoringProjectLinker->linkDelivery($secondDelivery, $secondScoringProject);

        $firstEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $firstScoringProject,
            null
        );

        $secondEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $secondScoringProject,
            null
        );

        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['deliveryIds' => ['delivery-one', 'delivery-two']]
        );

        self::assertSame(0, $this->countNumTasksInDatabase());

        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [
                    $firstEnrollment->getId()->asString(),
                    $secondEnrollment->getId()->asString()
                ],
                [
                    $firstDelivery->getId()->asString(),
                    $secondDelivery->getId()->asString()
                ],
                [
                    ItemAttemptsFixture::getTaoTestTakerIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF),
                    ItemAttemptsFixture::getTaoTestTakerIdFromReference(ItemAttemptsFixture::T1_D2_I2_ITEM_ATTEMPT_1_REF),
                ]
            )
        );

        self::assertSame(2, $this->countNumTasksInDatabase());
    }

    /**
     * @throws \ReflectionException
     */
    public function testNoTasksWithDeliveryExecutionId()
    {
        $firstDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $firstScoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        
        $this->deliveryToScoringProjectLinker->linkDelivery($firstDelivery, $firstScoringProject);
        
        $firstEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $firstScoringProject,
            null
        );
        
        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['deliveryExecutionIds' => [ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF)]]
        );
        
        self::assertSame(0, $this->countNumTasksInDatabase());
        
        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [$firstEnrollment->getId()->asString()],
                [$firstDelivery->getId()->asString()],
                [ItemAttemptsFixture::getTaoTestTakerIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF)],
                [ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF)]
            )
        );
        
        self::assertSame(1, $this->countNumTasksInDatabase());
    }

    /**
     * @throws ReflectionException
     */
    public function testNoTasksWith2DeliveryExecutionIdsOfOneTestTakerOneIdCalled()
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_8_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_6_REF);
        
        $this->deliveryToScoringProjectLinker->linkDelivery($delivery, $scoringProject);
        
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            null
        );
        
        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            [
                'deliveryExecutionIds' => [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF)
                ]
            ]
        );
        
        self::assertSame(0, $this->countNumTasksInDatabase());
        
        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [$enrollment->getId()->asString()],
                [$delivery->getId()->asString()],
                [ItemAttemptsFixture::getTaoTestTakerIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF)],
                [ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF)]
            )
        );
        
        self::assertSame(2, $this->countNumTasksInDatabase());
    }

    /**
     * @throws \ReflectionException
     */
    public function testNoTasksWith2DeliveryExecutionIdsOfOneTestTakerTwoIdsCalled()
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_8_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_6_REF);
        
        $this->deliveryToScoringProjectLinker->linkDelivery($delivery, $scoringProject);
        
        $enrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            null
        );
        
        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            [
                'deliveryExecutionIds' => [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF),
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_2_REF)
                ]
            ]
        );
        
        self::assertSame(0, $this->countNumTasksInDatabase());
        
        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [$enrollment->getId()->asString()],
                [$delivery->getId()->asString()],
                [ItemAttemptsFixture::getTaoTestTakerIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF)],
                [
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_1_REF),
                    ItemAttemptsFixture::getTaoDeliveryExecutionIdFromReferenceFromDuplicatedAttempt(ItemAttemptsFixture::T1_D8_I1_ITEM_ATTEMPT_2_REF)
                ]
            )
        );
        
        self::assertSame(4, $this->countNumTasksInDatabase());
    }

    /**
     * @throws \ReflectionException
     */
    public function testNoTasksOneDeliveryNoExecutions()
    {
        $firstDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $secondDelivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_7_REF);
    
        $firstScoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $secondScoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_5_REF);
        
        $this->deliveryToScoringProjectLinker->linkDelivery($firstDelivery, $firstScoringProject);
        $this->deliveryToScoringProjectLinker->linkDelivery($secondDelivery, $secondScoringProject);
        
        $firstEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $firstScoringProject,
            null
        );
        
        $secondEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $secondScoringProject,
            null
        );
        
        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['deliveryIds' => ['delivery-one', 'delivery-seven']]
        );
        
        self::assertSame(0, $this->countNumTasksInDatabase());
        
        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [
                    $firstEnrollment->getId()->asString(),
                    $secondEnrollment->getId()->asString()
                ],
                [
                    $firstDelivery->getId()->asString(),
                    $secondDelivery->getId()->asString()
                ],
                [
                    ItemAttemptsFixture::getTaoTestTakerIdFromReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF)
                ]
            )
        );
        
        self::assertSame(1, $this->countNumTasksInDatabase());
    }

    /**
     * @throws \ReflectionException
     */
    public function testUpdatesTaskStatus()
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);

        $this->deliveryToScoringProjectLinker->linkDelivery($delivery, $scoringProject);

        $oldEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_2_REF),
            $scoringProject,
            null
        );
        $newEnrollment = $this->enrollmentCreator->enrollUser(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            $scoringProject,
            null
        );

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $this->taskCreator->createTask($itemAttempt1, 'scoring', $oldEnrollment, 'scored');

        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_2_REF);
        $this->taskCreator->createTask($itemAttempt2, 'scoring', $oldEnrollment, 'submitted');

        $this->sessionTokenCreator->create(
            $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF),
            ['deliveryIds' => ['delivery-one', 'delivery-two']]
        );

        $this->messageBus->dispatch(
            new CreateLtiTasksCommand(
                [
                    $newEnrollment->getId()->asString()
                ],
                [
                    $delivery->getId()->asString(),
                    $delivery->getId()->asString()
                ],
                [
                    $itemAttempt1->getTaoTestTakerId(),
                    $itemAttempt2->getTaoTestTakerId(),
                ]
            )
        );

        $tasks = $this->entityManager->getRepository(Task::class)->findAll();
        foreach ($tasks as $task) {
            self::assertSame('scored', $task->getStatus());
        }
    }

    private function countNumTasksInDatabase(): int
    {
        return $this->entityManager->getRepository(Task::class)->count([]);
    }
}
