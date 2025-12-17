<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Entity\Task;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Fixtures\ScoringProject\ScoringProjectsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\DeliveryToScoringProjectLinker;
use App\Tests\Service\Entity\EnrollmentCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use ReflectionException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;

class CreateResponsesHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const TEST_TAKER_ID = 'test-taker-id';
    private const TAO_DELIVERY_EXECUTION_ID = 'tao-delivery-execution-id';

    private MessageBus $messageBus;
    private DeliveryToScoringProjectLinker $deliveryLinker;
    private EnrollmentCreator $enrollmentCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get(MessageBusInterface::class);
        $this->deliveryLinker = static::getContainer()->get(DeliveryToScoringProjectLinker::class);
        $this->enrollmentCreator = static::getContainer()->get(EnrollmentCreator::class);

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemsFixture::class);
        $this->addFixture(ScoringProjectsFixture::class);
        $this->executeFixtures();
    }

    /**
     * @dataProvider deliveryDataProvider
     * @throws ReflectionException
     */
    public function testItCreatesItemAttemptsAndTasks(string $deliveryRef): void
    {
        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference($deliveryRef);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $responses = [];

        /** @var Item $item */
        foreach ($delivery->getItems() as $item) {
            $this->enrollmentCreator->enrollUser($user, $scoringProject, $item->getCategory());
            $responses[$item->getQtiIdentifier()] = [];
        }

        $this->assertNumItemAttemptsInDatabase(0);
        $this->assertNumTasksInDatabase(0);

        $this->fireEvent(
            $delivery->getTenantId(),
            $delivery->getTaoDeliveryId(),
            self::TAO_DELIVERY_EXECUTION_ID,
            self::TEST_TAKER_ID,
            null,
            $responses
        );

        // For each created item attempt, a separate task will be created and assigned to user
        $this->assertNumItemAttemptsInDatabase(count($delivery->getItems()));
        $this->assertNumTasksInDatabase(count($delivery->getItems()));
    }

    public function deliveryDataProvider(): array
    {
        return [
            [DeliveriesFixture::T1_DELIVERY_1_REF],
            [DeliveriesFixture::T1_DELIVERY_2_REF],
            [DeliveriesFixture::T1_DELIVERY_3_REF],
            [DeliveriesFixture::T1_DELIVERY_4_REF],
            [DeliveriesFixture::T1_DELIVERY_5_REF],
            [DeliveriesFixture::T1_DELIVERY_6_REF],
        ];
    }

    /**
     * @dataProvider deliveryDataProvider
     * @throws \ReflectionException
     */
    public function testItThrowsExceptionOnAttemptToDuplicateProcessingSameDeliveryExecution(string $deliveryRef): void
    {
        $this->expectException(HandlerFailedException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Attempt of duplicate processing attempt 1 of delivery execution with TAO ID "%s"',
                self::TAO_DELIVERY_EXECUTION_ID
            )
        );

        $scoringProject = $this->getScoringProjectByReference(ScoringProjectsFixture::T1_SCORING_PROJECT_1_REF);
        $delivery = $this->getDeliveryByReference($deliveryRef);
        $this->deliveryLinker->linkDelivery($delivery, $scoringProject);

        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $responses = [];

        /** @var Item $item */
        foreach ($delivery->getItems() as $item) {
            $this->enrollmentCreator->enrollUser($user, $scoringProject, $item->getCategory());
            $responses[$item->getQtiIdentifier()] = [];
        }

        $this->assertNumItemAttemptsInDatabase(0);
        $this->assertNumTasksInDatabase(0);

        $this->fireEvent(
            $delivery->getTenantId(),
            $delivery->getTaoDeliveryId(),
            self::TAO_DELIVERY_EXECUTION_ID,
            self::TEST_TAKER_ID,
            null,
            $responses
        );

        // For each created item attempt, a separate task will be created and assigned to user
        $this->assertNumItemAttemptsInDatabase(count($delivery->getItems()));
        $this->assertNumTasksInDatabase(count($delivery->getItems()));

        $this->fireEvent(
            $delivery->getTenantId(),
            $delivery->getTaoDeliveryId(),
            self::TAO_DELIVERY_EXECUTION_ID,
            self::TEST_TAKER_ID,
            null,
            $responses
        );
    }

    public function testItThrowsExceptionIfDeliveryWithSpecifiedIdDoesNotExist(): void
    {
        $this->expectException(HandlerFailedException::class);

        $tenantId = 'tenant-1';
        $nonExistingTaoDeliveryId = 'non-existing-tao-delivery-id';
        $this->expectExceptionMessage(
            sprintf(
                'Delivery with TAO identifier "%s" does not exist at tenant "%s"',
                $nonExistingTaoDeliveryId,
                $tenantId
            )
        );

        $this->fireEvent($tenantId, $nonExistingTaoDeliveryId);
    }

    private function fireEvent(
        string $tenantId,
        string $taoDeliveryId,
        string $taoDeliveryExecutionId = self::TAO_DELIVERY_EXECUTION_ID,
        string $testTakerId = self::TEST_TAKER_ID,
        string $testTakerGroupId = null,
        array $responses = [],
        int $attempt = 1,
        ?string $locale = 'locale_1',
    ): void {
        $message = new CreateResponsesCommand(
            $tenantId,
            $taoDeliveryId,
            $taoDeliveryExecutionId,
            $testTakerId,
            'manual',
            $testTakerGroupId,
            $responses,
            $attempt,
            $locale
        );
        $this->messageBus->dispatch($message);
    }

    private function assertNumItemAttemptsInDatabase(int $expectedNum): void
    {
        $itemAttempts = $this->entityManager->getRepository(ItemAttempt::class)->findAll();
        self::assertCount($expectedNum, $itemAttempts);
    }

    private function assertNumTasksInDatabase(int $expectedNum): void
    {
        $tasks = $this->entityManager->getRepository(Task::class)->findAll();
        self::assertCount($expectedNum, $tasks);
    }
}
