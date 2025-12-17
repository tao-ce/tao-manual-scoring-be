<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Service\Entity;

use App\Domain\Entity\Delivery;
use Carbon\Carbon;

class DeliveryCreator extends AbstractEntityCreator
{
    private const TAO_DELIVERY_ID = 'tao-delivery-id';
    private const TEST_TITLE = 'test-title';
    private const TEST_QTI_IDENTIFIER = 'test-qti-identifier';

    public function createDelivery(
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier,
        string $tenant
    ): Delivery {
        $delivery = $this->createDeliveryEntity($tenant, $taoDeliveryId, $testTitle, $testQtiIdentifier);
        $this->entityManager->persist($delivery);
        $this->entityManager->flush();

        return $delivery;
    }

    public function createDeliveries(
        int $numToCreate,
        string $tenant,
        string $taoDeliveryId = self::TAO_DELIVERY_ID,
        string $testTitle = self::TEST_TITLE,
        string $testQtiIdentifier = self::TEST_QTI_IDENTIFIER
    ): array {
        $deliveries = [];
        for ($i = 0; $i < $numToCreate; $i++) {
            $delivery = $this->createDeliveryEntity(
                $tenant,
                $taoDeliveryId,
                $testTitle,
                $testQtiIdentifier
            );
            $this->entityManager->persist($delivery);
            $deliveries[] = $delivery;
        }
        $this->entityManager->flush();

        return $deliveries;
    }

    private function createDeliveryEntity(
        string $tenant,
        string $taoDeliveryId,
        string $testTitle,
        string $testQtiIdentifier
    ): Delivery {

        // If default param is passed, add unique prefix to keep identifier unique
        if ($taoDeliveryId === self::TAO_DELIVERY_ID) {
            $taoDeliveryId = uniqid($taoDeliveryId, true);
        }

        return new Delivery(
            $taoDeliveryId,
            $testTitle,
            $testQtiIdentifier,
            Carbon::now(),
            $tenant
        );
    }
}
