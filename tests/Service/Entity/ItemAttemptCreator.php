<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use App\Model\Delivery;

class ItemAttemptCreator extends AbstractEntityCreator
{
    public const TAO_DELIVERY_EXECUTION_ID = 'tao-delivery-execution-id';
    public const TAO_TEST_TAKER_ID = 'tao-test-taker-id';
    public const ITEM_QTI_IDENTIFIER = 'item-qti-identifier';
    public const ITEM_TITLE = 'item-title';

    /**
     * @return ItemAttempt[]
     */
    public function createItemAttempts(
        int $number,
        Item $item,
        string $taoTestTakerId = self::TAO_TEST_TAKER_ID,
        string $taoDeliveryExecutionId = self::TAO_DELIVERY_EXECUTION_ID
    ): array {
        $itemAttempts = [];

        $randPrefix = substr(sha1((string)rand()), 0, 5);
        $format = '%s_%s_%s';

        for ($i = 0; $i < $number; $i++) {
            $itemAttempt = $this->createItemAttemptEntity(
                sprintf($format, $randPrefix, $taoDeliveryExecutionId, $i),
                sprintf($format, $randPrefix, $taoTestTakerId, $i),
                $item
            );

            $this->entityManager->persist($itemAttempt);
            $itemAttempts[] = $itemAttempt;
        }
        $this->entityManager->flush();

        return $itemAttempts;
    }

    public function createItemAttempt(
        Item $item,
        string $taoTestTakerId = self::TAO_TEST_TAKER_ID,
        string $taoDeliveryExecutionId = self::TAO_DELIVERY_EXECUTION_ID,
        ?string $taoTestTakerGroupId = null
    ): ItemAttempt {
        $itemAttempt = $this->createItemAttemptEntity($taoDeliveryExecutionId, $taoTestTakerId, $item);
        $itemAttempt->setTaoTestTakerGroupId($taoTestTakerGroupId);

        $this->entityManager->persist($itemAttempt);
        $this->entityManager->flush();

        return $itemAttempt;
    }

    private function createItemAttemptEntity(
        string $taoDeliveryExecutionId,
        string $taoTestTakerId,
        Item $item
    ): ItemAttempt {
        return new ItemAttempt($taoDeliveryExecutionId, 1, true, $taoTestTakerId, $item);
    }

    /**
     * @return ItemAttempt[]
     */
    public function createItemAttemptsForEachDeliveryItem(int $number, Delivery $delivery): array
    {
        return [];
    }

    public function createItemAttemptWithItemCategory(
        Delivery $delivery,
        ?string $category = null,
        string $itemQtiIdentifier = self::ITEM_QTI_IDENTIFIER,
        string $itemTitle = self::ITEM_TITLE,
        string $taoDeliveryExecutionId = self::TAO_DELIVERY_EXECUTION_ID,
        string $taoTestTakerId = self::TAO_TEST_TAKER_ID
    ): ItemAttempt {
        $item = new Item(
            $itemQtiIdentifier,
            $itemTitle,
            $delivery->getTaoDeliveryId(),
            $delivery->getTestTitle(),
            $delivery->getTestQtiIdentifier(),
            $delivery->getReceivedAt(),
            $delivery->getTenantId(),
            null
        );
        $item->setCategory($category);
        $this->entityManager->persist($item);

        $itemAttempt = new ItemAttempt($taoDeliveryExecutionId, 1, true, $taoTestTakerId, $item);
        $this->entityManager->persist($itemAttempt);
        $this->entityManager->flush();

        return $itemAttempt;
    }

    public function createItemAttemptsWithItemCategory(
        Delivery $delivery,
        int $numItemAttempts,
        ?string $category = null
    ): array {
        for ($i = 0, $itemAttempts = []; $i < $numItemAttempts; $i++) {
            $itemAttempts[] = $this->createItemAttemptWithItemCategory($delivery, $category);
        }

        return $itemAttempts;
    }

    public function createItemAttemptWithTestTakerGroup(
        Delivery $delivery,
        ?string $testTakerGroup = null,
        string $itemQtiIdentifier = self::ITEM_QTI_IDENTIFIER,
        string $itemTitle = self::ITEM_TITLE,
        string $taoDeliveryExecutionId = self::TAO_DELIVERY_EXECUTION_ID,
        string $taoTestTakerId = self::TAO_TEST_TAKER_ID
    ): ItemAttempt {
        $item = new Item(
            $itemQtiIdentifier,
            $itemTitle,
            $delivery->getTaoDeliveryId(),
            $delivery->getTestTitle(),
            $delivery->getTestQtiIdentifier(),
            $delivery->getReceivedAt(),
            $delivery->getTenantId(),
            null
        );
        $this->entityManager->persist($item);

        $itemAttempt = new ItemAttempt($taoDeliveryExecutionId, 1, true, $taoTestTakerId, $item);
        $itemAttempt->setTaoTestTakerGroupId($testTakerGroup);
        $this->entityManager->persist($itemAttempt);
        $this->entityManager->flush();

        return $itemAttempt;
    }

    public function createItemAttemptsWithTestTakerGroup(
        Delivery $delivery,
        int $numToCreate,
        ?string $groupName = null
    ): array {
        for ($i = 0, $itemAttempts = []; $i < $numToCreate; $i++) {
            $itemAttempts[] = $this->createItemAttemptWithTestTakerGroup($delivery, $groupName);
        }

        return $itemAttempts;
    }
}
