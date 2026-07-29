<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures\Item;

use App\Domain\Entity\Item;
use App\Tests\Fixtures\Delivery\DeliveriesFixture;
use App\Tests\Fixtures\Fixture;
use App\Tests\Traits\FixtureReferenceResolverTrait;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use ReflectionException;

/**
 * Creates 18 Items - 16 Items for Tenant 1; 2 Items for Tenant 2.
 *
 * All the items, unless specified in comment, will have 1 Item Attempt and 1 Outcome Declaration.
 *
 * Tenant 1:
 *  - 6 Items for Delivery 1 (2 Items without any categories, 1 Item with category 1, 1 Item with category 2, and 2 Items with all categories)
 *  - 6 Items for Delivery 2 (2 Items without any categories, 1 Item with category 3, 1 Item with category 4, and 2 Items with all categories)
 *  - 1 Item with all categories for Delivery 3
 *  - 1 Item with all categories for Delivery 4
 *  - 1 Item with all categories for Delivery 5
 *  - 1 Item with all categories for Delivery 6
 *
 * Tenant 2:
 *  - 1 Item without any categories for Delivery 1
 *  - 1 Item with all categories for Delivery 1
 *
 * Common values:
 *  - qtiIdentifier = "qtiIdentifier-*" (where * is an Item reference)
 *  - title = "title-*" (where * is an Item reference)
 */
class ItemsFixture extends Fixture implements DependentFixtureInterface
{
    use FixtureReferenceResolverTrait;

    public const CATEGORY_1 = 'x-tao-scoring-assignmentCriterion_1';
    public const CATEGORY_2 = 'x-tao-scoring-assignmentCriterion_2';
    public const CATEGORY_3 = 'x-tao-scoring-assignmentCriterion_3';
    public const CATEGORY_4 = 'x-tao-scoring-assignmentCriterion_4';

    // Tenant 1

    // Delivery 1; Categories: none
    public const T1_D1_ITEM_1_REF = 't1-d1-item-1'; // This Item will have multiple Item Attempts
    // Delivery 1; Categories: 1
    public const T1_D1_ITEM_2_REF = 't1-d1-item-2'; // This Item will have multiple Outcome Declarations
    // Delivery 1; Categories: (all) 1, 2, 3, 4
    public const T1_D1_ITEM_3_REF = 't1-d1-item-3'; // This Item won't have any Item Attempts

    // Delivery 1; Categories: none
    public const T1_D1_ITEM_4_REF = 't1-d1-item-4'; // This Item won't have any Item Attempts
    // Delivery 1; Categories: 2
    public const T1_D1_ITEM_5_REF = 't1-d1-item-5'; // This Item will have multiple Outcome Declarations
    // Delivery 1; Categories: all (1, 2, 3, 4)
    public const T1_D1_ITEM_6_REF = 't1-d1-item-6'; // This Item will have multiple Item Attempts

    // Delivery 2; Categories: none
    public const T1_D2_ITEM_1_REF = 't1-d2-item-1'; // This Item won't have any Item Attempts
    // Delivery 2; Categories: 3
    public const T1_D2_ITEM_2_REF = 't1-d2-item-2'; // This Item will have multiple Outcome Declarations
    // Delivery 2; Categories: (all) 1, 2, 3, 4
    public const T1_D2_ITEM_3_REF = 't1-d2-item-3'; // This Item will have multiple Item Attempts

    // Delivery 2; Categories: none
    public const T1_D2_ITEM_4_REF = 't1-d2-item-4'; // This Item will have multiple Item Attempts
    // Delivery 2; Categories: 4
    public const T1_D2_ITEM_5_REF = 't1-d2-item-5'; // This Item will have multiple Outcome Declarations
    // Delivery 2; Categories: all (1, 2, 3, 4)
    public const T1_D2_ITEM_6_REF = 't1-d2-item-6'; // This Item won't have any Item Attempts

    // Delivery 3;
    public const T1_D3_ITEM_1_REF = 't1-d3-item-1'; // All categories
    public const T1_D3_ITEM_2_REF = 't1-d3-item-2'; // Multiple categories, related task not assigned to user
    public const T1_D3_ITEM_3_REF = 't1-d3-item-3'; // One category, related task not assigned to user

    // Delivery 4; Categories: all (1, 2, 3, 4)
    public const T1_D4_ITEM_1_REF = 't1-d4-item-1';

    // Delivery 5; Categories: all (1, 2, 3, 4)
    public const T1_D5_ITEM_1_REF = 't1-d5-item-1';

    // Delivery 6; Categories: all (1, 2, 3, 4)
    public const T1_D6_ITEM_1_REF = 't1-d6-item-1';
    
    
    // Delivery 8; Categories: none
    public const T1_D8_ITEM_1_REF = 't1-d8-item-1'; // This Item will have 2 Item Attempts of the same TT (2 executions)
    public const T1_D8_ITEM_2_REF = 't1-d8-item-2'; // This Item will have 2 Item Attempts of the same TT (2 executions)

    // Tenant 2

    // Delivery 1; Categories: none
    public const T2_D1_ITEM_1_REF = 't2-d1-item-1';
    // Delivery 1; Categories: all (1, 2, 3, 4)
    public const T2_D1_ITEM_2_REF = 't2-d1-item-2';

    public function getDependencies(): array
    {
        return [
            DeliveriesFixture::class,
        ];
    }

    /**
     * @throws ReflectionException
     */
    public function load(ObjectManager $manager): void
    {
        /* @var string $itemReference */
        foreach ($this->getItemsData() as $itemReference => $data) {
            [$deliveryReference, $category] = $data;

            $delivery = $this->getDeliveryByReference($deliveryReference);

            $item = new Item(
                self::getQtiIdentifierFromReference($itemReference),
                self::getTitleFromReference($itemReference),
                $delivery->getTaoDeliveryId(),
                $delivery->getTestTitle(),
                $delivery->getTestQtiIdentifier(),
                $delivery->getReceivedAt(),
                $delivery->getTenantId(),
                null
            );

            $this->setId($item, $itemReference);

            $item->setCategory($category);

            $manager->persist($item);
            $this->setReference($itemReference, $item);
        }

        $manager->flush();
    }

    private function getItemsData(): array
    {
        return [
            // Tenant 1; Delivery 1
            self::T1_D1_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_2,
            ],
            self::T1_D1_ITEM_2_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_1,
            ],
            self::T1_D1_ITEM_3_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_1,
            ],
            self::T1_D1_ITEM_4_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_3,
            ],
            self::T1_D1_ITEM_5_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_2,
            ],
            self::T1_D1_ITEM_6_REF => [
                DeliveriesFixture::T1_DELIVERY_1_REF,
                self::CATEGORY_1,
            ],
            // Tenant 1; Delivery 2
            self::T1_D2_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_4,
            ],
            self::T1_D2_ITEM_2_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_3,
            ],
            self::T1_D2_ITEM_3_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_1,
            ],
            self::T1_D2_ITEM_4_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_2,
            ],
            self::T1_D2_ITEM_5_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_4,
            ],
            self::T1_D2_ITEM_6_REF => [
                DeliveriesFixture::T1_DELIVERY_2_REF,
                self::CATEGORY_1,
            ],
            // Tenant 1; Delivery 3
            self::T1_D3_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_3_REF,
                self::CATEGORY_1,
            ],
            self::T1_D3_ITEM_2_REF => [
                DeliveriesFixture::T1_DELIVERY_3_REF,
                self::CATEGORY_2,
            ],
            self::T1_D3_ITEM_3_REF => [
                DeliveriesFixture::T1_DELIVERY_3_REF,
                self::CATEGORY_2,
            ],
            // Tenant 1; Delivery 4
            self::T1_D4_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_4_REF,
                self::CATEGORY_1,
            ],
            // Tenant 1; Delivery 5
            self::T1_D5_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_5_REF,
                self::CATEGORY_1,
            ],
            // Tenant 1; Delivery 6
            self::T1_D6_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_6_REF,
                self::CATEGORY_1,
            ],
            // Tenant 1; Delivery 8
            self::T1_D8_ITEM_1_REF => [
                DeliveriesFixture::T1_DELIVERY_8_REF,
                self::CATEGORY_2,
            ],
            self::T1_D8_ITEM_2_REF => [
                DeliveriesFixture::T1_DELIVERY_8_REF,
                self::CATEGORY_2,
            ],
            // Tenant 2; Delivery 1
            self::T2_D1_ITEM_1_REF => [
                DeliveriesFixture::T2_DELIVERY_1_REF,
                self::CATEGORY_1,
            ],
            self::T2_D1_ITEM_2_REF => [
                DeliveriesFixture::T2_DELIVERY_1_REF,
                self::CATEGORY_1,
            ],
        ];
    }

    public static function getQtiIdentifierFromReference(string $reference): string
    {
        return sprintf('qtiIdentifier-%s', $reference);
    }

    public static function getTitleFromReference(string $reference): string
    {
        return sprintf('title-%s', $reference);
    }
}
