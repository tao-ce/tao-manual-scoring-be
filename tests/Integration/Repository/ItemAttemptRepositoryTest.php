<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\Task;
use App\Domain\Exception\ItemAttemptNotFoundException;
use App\Repository\ItemAttemptRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ItemAttemptRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private ItemAttemptRepository $subject;
    private TaskCreator $taskCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->subject = static::getContainer()->get(ItemAttemptRepository::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);
    }

    protected function tearDown(): void
    {
        $this->taskCreator->setTargetUser(null);
        $this->taskCreator->setSessionTokenId(null);
        parent::tearDown();
    }

    public function testFindAllByIds(): void
    {
        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I2_ITEM_ATTEMPT_1_REF);

        $result = $this->subject->findAllByIds([
            $itemAttempt1->getId()->asString(),
            $itemAttempt2->getId()->asString(),
        ]);

        self::assertCount(2, $result);
    }

    public function testFindAllByIdsReturnsEmptyCollectionForNonExistentIds(): void
    {
        $result = $this->subject->findAllByIds(['non-existent-id-1', 'non-existent-id-2']);

        self::assertCount(0, $result);
    }

    public function testCountByUserAndDelivery(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->sessionTokenCreator->create($user, null);
        $this->entityManager->flush();

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $this->taskCreator->createTask($itemAttempt, 'scoring', Task::STATUS_UNSCORED);

        $count = $this->subject->countByUserAndDelivery($user, $delivery->getTaoDeliveryId());

        self::assertSame(1, $count);
    }

    public function testCountByUserAndDeliveryReturnsZeroWhenNoTasks(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $count = $this->subject->countByUserAndDelivery($user, $delivery->getTaoDeliveryId());

        self::assertSame(0, $count);
    }

    public function testCountByUserAndDeliveries(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $itemAttempt1 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $itemAttempt2 = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D2_I2_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->sessionTokenCreator->create($user, null);
        $this->entityManager->flush();

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $this->taskCreator->createTask($itemAttempt1, 'scoring', Task::STATUS_UNSCORED);
        $this->taskCreator->createTask($itemAttempt2, 'scoring', Task::STATUS_UNSCORED);

        $counts = $this->subject->countByUserAndDeliveries($user, [
            $delivery1->getTaoDeliveryId(),
            $delivery2->getTaoDeliveryId(),
        ]);

        self::assertSame(1, $counts[$delivery1->getTaoDeliveryId()]);
        self::assertSame(1, $counts[$delivery2->getTaoDeliveryId()]);
    }

    public function testHasItemAttemptsForDeliveryIdsAndTestTakerIds(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $result = $this->subject->hasItemAttemptsForDeliveryIdsAndTestTakerIds(
            [$delivery->getTaoDeliveryId()],
            [$itemAttempt->getTaoTestTakerId()]
        );

        self::assertTrue($result);
    }

    public function testHasItemAttemptsForDeliveryIdsAndTestTakerIdsReturnsFalseWhenNone(): void
    {
        $result = $this->subject->hasItemAttemptsForDeliveryIdsAndTestTakerIds(
            ['non-existent-delivery'],
            ['non-existent-test-taker']
        );

        self::assertFalse($result);
    }

    public function testFindAllByTaoTestTakerIds(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $result = $this->subject->findAllByTaoTestTakerIds([$itemAttempt->getTaoTestTakerId()]);

        self::assertGreaterThanOrEqual(1, $result->count());
    }

    public function testFindAllByTaoDeliveryExecutionIdThrowsExceptionWhenNotFound(): void
    {
        $this->expectException(ItemAttemptNotFoundException::class);

        $this->subject->findAllByTaoDeliveryExecutionId('non-existent-execution-id', 1);
    }

    public function testFindAllByTaoDeliveryExecutionId(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $result = $this->subject->findAllByTaoDeliveryExecutionId(
            $itemAttempt->getTaoDeliveryExecutionId(),
            $itemAttempt->getAttempt()
        );

        self::assertGreaterThanOrEqual(1, count($result));
    }

    public function testHasItemAttemptsForDeliveryExecutionIds(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $result = $this->subject->hasItemAttemptsForDeliveryExecutionIds([
            $itemAttempt->getTaoDeliveryExecutionId(),
        ]);

        self::assertTrue($result);
    }

    public function testCountItemAttemptsForDeliveryExecutionIds(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $count = $this->subject->countItemAttemptsForDeliveryExecutionIds([
            $itemAttempt->getTaoDeliveryExecutionId(),
        ]);

        self::assertGreaterThanOrEqual(1, $count);
    }

    public function testFindDeliveryIdsByDeliveryExecutionIds(): void
    {
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $result = $this->subject->findDeliveryIdsByDeliveryExecutionIds([
            $itemAttempt->getTaoDeliveryExecutionId(),
        ]);

        self::assertContains($delivery->getTaoDeliveryId(), $result);
    }

    public function testFindDeliveryIdsByDeliveryExecutionIdsReturnsEmptyForEmptyInput(): void
    {
        $result = $this->subject->findDeliveryIdsByDeliveryExecutionIds([]);

        self::assertEmpty($result);
    }
}
