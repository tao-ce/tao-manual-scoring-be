<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\MessageHandler\Command;

use App\Domain\Entity\ItemAttempt;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Traits\DatabaseTestingTrait;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;

final class CreateResponsesCommandHandlerTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private const TENANT_ID = 'tenant-1';
    private const TEST_TAKER_ID = 'test-taker-id';
    private const DELIVERY_EXECUTION_ID = 'delivery-execution-id';
    private const ENGINE_NAME = 'manual';

    private MessageBusInterface $messageBus;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->messageBus = static::getContainer()->get('messenger.bus.default');

        $this->addFixture(ItemsFixture::class);
        $this->executeFixtures();
    }

    public function testItCreatesItemAttemptsFromResponses(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $item1 = $this->getItemByReference(ItemsFixture::T1_D1_ITEM_1_REF);
        $item2 = $this->getItemByReference(ItemsFixture::T1_D1_ITEM_2_REF);

        $responses = [
            $item1->getQtiIdentifier() => ['response' => 'value1'],
            $item2->getQtiIdentifier() => ['response' => 'value2'],
        ];

        $this->assertItemAttemptCount(0);

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            self::DELIVERY_EXECUTION_ID,
            $responses
        );

        $this->assertItemAttemptCount(2);

        $itemAttempts = $this->entityManager->getRepository(ItemAttempt::class)->findAll();
        self::assertSame(self::DELIVERY_EXECUTION_ID, $itemAttempts[0]->getTaoDeliveryExecutionId());
        self::assertSame(self::TEST_TAKER_ID, $itemAttempts[0]->getTestTakerId());
    }

    public function testItThrowsExceptionOnDuplicateProcessing(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);
        $item = $this->getItemByReference(ItemsFixture::T1_D2_ITEM_1_REF);

        $responses = [
            $item->getQtiIdentifier() => ['response' => 'value'],
        ];

        $deliveryExecutionId = 'unique-delivery-execution-id';

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            $deliveryExecutionId,
            $responses
        );

        $this->assertItemAttemptCount(1);

        $this->expectException(HandlerFailedException::class);
        $this->expectExceptionMessage(
            sprintf(
                'Attempt of duplicate processing attempt 1 of delivery execution with TAO ID "%s"',
                $deliveryExecutionId
            )
        );

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            $deliveryExecutionId,
            $responses
        );
    }

    public function testItOnlyCreatesItemAttemptsForMatchingResponses(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $item1 = $this->getItemByReference(ItemsFixture::T1_D1_ITEM_3_REF);

        $responses = [
            $item1->getQtiIdentifier() => ['response' => 'value'],
            'non-existing-item-qti-id' => ['response' => 'should-be-ignored'],
        ];

        $this->assertItemAttemptCount(0);

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            'execution-matching-test',
            $responses
        );

        $this->assertItemAttemptCount(1);
    }

    public function testItSkipsNonManualEngineMessages(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $item = $this->getItemByReference(ItemsFixture::T1_D1_ITEM_4_REF);

        $responses = [
            $item->getQtiIdentifier() => ['response' => 'value'],
        ];

        $this->assertItemAttemptCount(0);

        $command = new CreateResponsesCommand(
            self::TENANT_ID,
            $delivery->getTaoDeliveryId(),
            'execution-non-manual',
            self::TEST_TAKER_ID,
            'automatic',
            null,
            $responses,
            null,
            1,
            null
        );

        $this->messageBus->dispatch($command);

        $this->assertItemAttemptCount(0);
    }

    public function testItHandlesMultipleAttempts(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_8_REF);
        $item = $this->getItemByReference(ItemsFixture::T1_D8_ITEM_1_REF);

        $responses = [
            $item->getQtiIdentifier() => ['response' => 'value'],
        ];

        $deliveryExecutionId = 'multi-attempt-execution';

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            $deliveryExecutionId,
            $responses,
            1
        );

        $this->assertItemAttemptCount(1);

        $this->dispatchCommand(
            $delivery->getTaoDeliveryId(),
            $deliveryExecutionId,
            $responses,
            2
        );

        $this->assertItemAttemptCount(2);

        $itemAttempts = $this->entityManager->getRepository(ItemAttempt::class)->findBy(
            ['taoDeliveryExecutionId' => $deliveryExecutionId]
        );

        $currentAttempts = array_filter($itemAttempts, fn($ia) => $ia->isCurrent());
        self::assertCount(1, $currentAttempts);
        self::assertSame(2, array_values($currentAttempts)[0]->getAttempt());
    }

    private function dispatchCommand(
        string $taoDeliveryId,
        string $deliveryExecutionId,
        array $responses,
        int $attempt = 1
    ): void {
        $command = new CreateResponsesCommand(
            self::TENANT_ID,
            $taoDeliveryId,
            $deliveryExecutionId,
            self::TEST_TAKER_ID,
            self::ENGINE_NAME,
            null,
            $responses,
            null,
            $attempt,
            null
        );

        $this->messageBus->dispatch($command);
    }

    private function assertItemAttemptCount(int $expected): void
    {
        $count = $this->entityManager->getRepository(ItemAttempt::class)->count([]);
        self::assertSame($expected, $count);
    }
}
