<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Domain\Entity\Task;
use App\Domain\Exception\ItemNotFoundException;
use App\Domain\ValueObject\Id\ItemId;
use App\Repository\ItemRepository;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Item\ItemsFixture;
use App\Tests\Fixtures\ItemAttempt\ItemAttemptsFixture;
use App\Tests\Fixtures\User\WorkflowUsersFixture;
use App\Tests\Service\Entity\SessionTokenCreator;
use App\Tests\Service\Entity\TaskCreator;
use App\Tests\Traits\DatabaseTestingTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ItemRepositoryTest extends KernelTestCase
{
    use DatabaseTestingTrait;

    private ItemRepository $subject;
    private TaskCreator $taskCreator;
    private SessionTokenCreator $sessionTokenCreator;

    protected function setUp(): void
    {
        $this->setUpDatabase(static::bootKernel());

        $this->addFixture(WorkflowUsersFixture::class);
        $this->addFixture(ItemAttemptsFixture::class);
        $this->executeFixtures();

        $this->subject = static::getContainer()->get(ItemRepository::class);
        $this->taskCreator = static::getContainer()->get(TaskCreator::class);
        $this->sessionTokenCreator = static::getContainer()->get(SessionTokenCreator::class);
    }

    protected function tearDown(): void
    {
        $this->taskCreator->setTargetUser(null);
        $this->taskCreator->setSessionTokenId(null);
        parent::tearDown();
    }

    public function testFindById(): void
    {
        $item = $this->getItemByReference(ItemsFixture::T1_D1_ITEM_1_REF);

        $foundItem = $this->subject->findById($item->getId());

        self::assertSame($item->getId()->asString(), $foundItem->getId()->asString());
    }

    public function testFindByIdThrowsExceptionWhenNotFound(): void
    {
        $this->expectException(ItemNotFoundException::class);

        $this->subject->findById(new ItemId('non-existent-item-id'));
    }

    public function testFindAllByTaoDeliveryIds(): void
    {
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $items = $this->subject->findAllByTaoDeliveryIds([
            $delivery1->getTaoDeliveryId(),
            $delivery2->getTaoDeliveryId(),
        ]);

        self::assertGreaterThan(0, $items->count());
    }

    public function testFindAllByTaoDeliveryIdsReturnsEmptyForNonExistent(): void
    {
        $items = $this->subject->findAllByTaoDeliveryIds(['non-existent-delivery-id']);

        self::assertCount(0, $items);
    }

    public function testCountAllByTaoDeliveryId(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $count = $this->subject->countAllByTaoDeliveryId($delivery->getTaoDeliveryId(), 'tenant-1');

        self::assertGreaterThan(0, $count);
    }

    public function testCountAllByTaoDeliveryIdReturnsZeroForNonExistent(): void
    {
        $count = $this->subject->countAllByTaoDeliveryId('non-existent-delivery', 'tenant-1');

        self::assertSame(0, $count);
    }

    public function testCountDeliveriesOfItemsByTaoDeliveryIds(): void
    {
        $delivery1 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);
        $delivery2 = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_2_REF);

        $count = $this->subject->countDeliveriesOfItemsByTaoDeliveryIds([
            $delivery1->getTaoDeliveryId(),
            $delivery2->getTaoDeliveryId(),
        ]);

        self::assertSame(2, $count);
    }

    public function testCountDeliveriesOfItemsByTaoDeliveryIdsReturnsZeroForNonExistent(): void
    {
        $count = $this->subject->countDeliveriesOfItemsByTaoDeliveryIds(['non-existent-1', 'non-existent-2']);

        self::assertSame(0, $count);
    }

    public function testFindByUserAndTenant(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);
        $itemAttempt = $this->getItemAttemptByReference(ItemAttemptsFixture::T1_D1_I1_ITEM_ATTEMPT_1_REF);

        $sessionToken = $this->sessionTokenCreator->create($user, null);
        $this->entityManager->flush();

        $this->taskCreator->setTargetUser($user);
        $this->taskCreator->setSessionTokenId($sessionToken->getId()->asString());
        $this->taskCreator->createTask($itemAttempt, 'scoring', Task::STATUS_UNSCORED);

        $items = $this->subject->findByUserAndTenant($user, 'tenant-1', false);

        self::assertGreaterThan(0, $items->count());
    }

    public function testFindByUserAndTenantReturnsEmptyWhenNoTasks(): void
    {
        $user = $this->getUserByReference(WorkflowUsersFixture::T1_USER_1_REF);

        $items = $this->subject->findByUserAndTenant($user, 'tenant-1', false);

        self::assertCount(0, $items);
    }

    public function testFindByTaoDeliveryIdTenantAndLocale(): void
    {
        $delivery = $this->getDeliveryByReference(DeliveriesFixture::T1_DELIVERY_1_REF);

        $items = $this->subject->findByTaoDeliveryIdTenantAndLocale(
            $delivery->getTaoDeliveryId(),
            'tenant-1',
            null
        );

        self::assertGreaterThan(0, $items->count());
    }
}
