<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\Delivery;

use App\Domain\Entity\Delivery;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Carbon\Carbon;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Creates 7 Deliveries - 6 for Tenant 1, and 1 for Tenant 2.
 *
 * Details:
 *  - Tenant 1
 *      - 4 Deliveries - 1 Delivery for every Scoring Project
 *      - 1 Delivery for Scoring Project 1 to test multiple-deliveries cases
 *      - 1 Delivery not dedicated for any Scoring Project to test unlinked cases
 *  - Tenant 2
 *      - 1 Delivery for Scoring Project 1
 *
 * Common values:
 *  - title = "title-*" (where * is a Delivery reference)
 *  - taoDeliveryId = "taoDeliveryId-*" (where * is a Delivery reference)
 *  - receivedAt = NOW()
 */
class DeliveriesFixture extends Fixture
{
    use FixtureReferenceResolverTrait;

    // Tenant 1

    // Dedicated for Scoring Project 1
    public const T1_DELIVERY_1_REF = 't1-delivery-1';
    // Dedicated for Scoring Project 1
    public const T1_DELIVERY_2_REF = 't1-delivery-2';
    // Dedicated for Scoring Project 2
    public const T1_DELIVERY_3_REF = 't1-delivery-3';
    // Dedicated for Scoring Project 3
    public const T1_DELIVERY_4_REF = 't1-delivery-4';
    // Dedicated for Scoring Project 4
    public const T1_DELIVERY_5_REF = 't1-delivery-5';
    // Not dedicated to any Scoring Project
    public const T1_DELIVERY_6_REF = 't1-delivery-6';
    // Dedicated for Scoring Project 5
    public const T1_DELIVERY_7_REF = 't1-delivery-7';
    
    public const T1_DELIVERY_8_REF = 't1-delivery-8';

    // Tenant 2
    public const T2_DELIVERY_1_REF = 't2-delivery-1';

    /**
     * @throws ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        foreach ($this->getDeliveriesData() as $deliveryReference => $tenant) {

            $delivery = new Delivery(
                self::getTaoDeliveryIdFromReference($deliveryReference),
                self::getTestTitleFromReference($deliveryReference),
                self::getTestQtiIdentifierFromReference($deliveryReference),
                Carbon::createFromTimestamp(self::getReceivedAtFromReference($deliveryReference)),
                $tenant
            );

            $this->setId($delivery, $deliveryReference);

            $manager->persist($delivery);
            $this->setReference($deliveryReference, $delivery);
        }

        $manager->flush();
    }

    private function getDeliveriesData(): array
    {
        return [
            // Tenant 1
            self::T1_DELIVERY_1_REF => 'tenant-1',
            self::T1_DELIVERY_2_REF => 'tenant-1',
            self::T1_DELIVERY_3_REF => 'tenant-1',
            self::T1_DELIVERY_4_REF => 'tenant-1',
            self::T1_DELIVERY_5_REF => 'tenant-1',
            self::T1_DELIVERY_6_REF => 'tenant-1',
            self::T1_DELIVERY_7_REF => 'tenant-1',
            self::T1_DELIVERY_8_REF => 'tenant-1',
            // Tenant 2
            self::T2_DELIVERY_1_REF => 'tenant-2',
        ];
    }

    public static function getTaoLabelFromReference(string $reference): string
    {
        return sprintf('taoLabel-%s', $reference);
    }

    public static function getTaoDeliveryIdFromReference(string $reference): string
    {
        return sprintf('taoDeliveryId-%s', $reference);
    }

    public static function getTestTitleFromReference(string $reference): string
    {
        return sprintf('testTitle-%s', $reference);
    }

    public static function getTestQtiIdentifierFromReference(string $reference): string
    {
        return sprintf('testQtiIdentifier-%s', $reference);
    }

    public static function getReceivedAtFromReference(string $reference): int
    {
        $index = preg_replace('~\D~', '', $reference);

        return 1598261900 + (int)$index;
    }
}
