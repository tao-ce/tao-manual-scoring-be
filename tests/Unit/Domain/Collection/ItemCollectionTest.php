<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\ItemCollection;
use App\Domain\Entity\Item;
use App\Domain\Exception\CollectionException;
use PHPUnit\Framework\TestCase;

final class ItemCollectionTest extends TestCase
{
    public function testConstructor(): void
    {
        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Item" but "stdClass" was given');

        new ItemCollection([$this->createMock(Item::class), new \stdClass()]);
    }

    public function testOffsetSet(): void
    {
        $collection = new ItemCollection([]);
        $collection->offsetSet('foo', $this->createMock(Item::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Item" but "stdClass" was given');

        $collection->offsetSet('bar', new \stdClass());
    }

    public function testSet(): void
    {
        $collection = new ItemCollection([]);
        $collection->set('foo', $this->createMock(Item::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Item" but "stdClass" was given');

        $collection->set('bar', new \stdClass());
    }

    public function testAdd(): void
    {
        $collection = new ItemCollection([]);
        $collection->add($this->createMock(Item::class));

        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\Item" but "stdClass" was given');

        $collection->add(new \stdClass());
    }

    public function testGetCategoriesOnItemCollection(): void
    {
        $itemMock1 = $this->createMock(Item::class);
        $itemMock1->method('getCategory')->willReturn('category-1');

        $itemMock2 = $this->createMock(Item::class);
        $itemMock2->method('getCategory')->willReturn('category-2');

        $itemMock3 = $this->createMock(Item::class);
        $itemMock3->method('getCategory')->willReturn('category-1');

        $itemMock4 = $this->createMock(Item::class);
        $itemMock4->method('getCategory')->willReturn(null);

        $collection = new ItemCollection([$itemMock1, $itemMock2, $itemMock3, $itemMock4]);

        self::assertSame(['category-1', 'category-2'], $collection->getCategories());
    }

    public function testGetSortByOrderNumberAscending(): void
    {
        $firstItemMock = $this->createMock(Item::class);
        $firstItemMock->method('getOrderNumber')->willReturn(110);

        $secondItemMock = $this->createMock(Item::class);
        $secondItemMock->method('getOrderNumber')->willReturn(75);

        $thirdItemMock = $this->createMock(Item::class);
        $thirdItemMock->method('getOrderNumber')->willReturn(9);

        $collection = new ItemCollection([$firstItemMock, $secondItemMock, $thirdItemMock]);
        $collectionSortedByQtiIdentifier = $collection->getSortByOrderNumberAscending();

        self::assertSame($thirdItemMock, $collectionSortedByQtiIdentifier->first());
        self::assertSame($secondItemMock, $collectionSortedByQtiIdentifier->next());
        self::assertSame($firstItemMock, $collectionSortedByQtiIdentifier->next());
    }

    public function testTestTakerIds(): void
    {
        $firstItem = $this->createMock(Item::class);
        $firstItem->method('getTaoDeliveryId')->willReturn('1');

        $secondItem = $this->createMock(Item::class);
        $secondItem->method('getTaoDeliveryId')->willReturn('2');

        $itemAttemptCollection = new ItemCollection(
            [$firstItem, $secondItem]
        );

        self::assertSame(
            ['1', '2'],
            $itemAttemptCollection->getTaoDeliveryIds()
        );
    }
}
