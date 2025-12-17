<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Model\Delivery;
use App\Factory\Exception\FactoryException;
use App\Factory\ItemFactory;
use DateTime;
use PHPUnit\Framework\TestCase;

final class ItemFactoryTest extends TestCase
{
    private const CATEGORY_PREFIX = 'x-test-category-';
    private ItemFactory $subject;

    protected function setUp(): void
    {
        $this->subject = new ItemFactory(self::CATEGORY_PREFIX);
    }

    public function testItCanCreateItem(): void
    {
        $params = [
            $qtiIdentifier = 'qtiIdentifier',
            $title = 'title',
            $delivery = new Delivery(
                'taoDeliveryId',
                'testTitle',
                'testQtiIdentifier',
                new DateTime(),
                'tenantId'
            ),
            $locale = 'locale_1'
        ];
        $item = $this->subject->create(...$params);

        $this->assertSame($qtiIdentifier, $item->getQtiIdentifier());
        $this->assertSame($title, $item->getTitle());
        $this->assertSame($delivery->getTaoDeliveryId(), $item->getTaoDeliveryId());
        $this->assertSame($locale, $item->getLocale());
        $this->assertEmpty($item->getCategory());
        $this->assertEmpty($item->getDiscardedCategories());
        $this->assertEmpty($item->getOrderNumber());
    }

    /**
     * @dataProvider categoriesDataProvider
     */
    public function testItCanCreateItemWithCategories(
        array $categories,
        ?string $expectedMainCategory,
        array $expectedDiscardedCategories
    ): void {

        $params = [
            $qtiIdentifier = 'qtiIdentifier',
            $title = 'title',
            $delivery = new Delivery(
                'taoDeliveryId',
                'testTitle',
                'testQtiIdentifier',
                new DateTime(),
                'tenantId'
            ),
            $locale = 'locale_1',
            $categories,
            $orderNumber = 1
        ];
        $item = $this->subject->create(...$params);


        $this->assertSame($qtiIdentifier, $item->getQtiIdentifier());
        $this->assertSame($title, $item->getTitle());
        $this->assertSame($locale, $item->getLocale());
        $this->assertSame($delivery->getTaoDeliveryId(), $item->getTaoDeliveryId());
        $this->assertSame($expectedMainCategory, $item->getCategory());
        $this->assertSame($expectedDiscardedCategories, $item->getDiscardedCategories());
        $this->assertSame($orderNumber, $item->getOrderNumber());
    }

    public function categoriesDataProvider(): array
    {
        return [
            'empty_categories' => [[], null, []],
            'only_one_no_prefix' => [['foo'], null, ['foo']],
            'only_one_with_prefix' => [[self::CATEGORY_PREFIX . 'foo'], self::CATEGORY_PREFIX . 'foo', []],
            'multiple_not_sorted_no_prefix' => [['foo', 'bar', 'baz'], null, ['bar', 'baz', 'foo']],
            'multiple_not_sorted_one_prefixed' => [['foo', 'bar', self::CATEGORY_PREFIX . 'baz'], self::CATEGORY_PREFIX . 'baz', ['bar', 'foo']],
            'check_for_natural_sort_all_prefixed' => [
                [self::CATEGORY_PREFIX . 'bar12c', self::CATEGORY_PREFIX . 'bar10', self::CATEGORY_PREFIX . 'bar1a'],
                self::CATEGORY_PREFIX . 'bar1a',
                [self::CATEGORY_PREFIX . 'bar10', self::CATEGORY_PREFIX . 'bar12c'],
            ],
        ];
    }

    public function testItThrowsExceptionOnEmptyQtiIdentifier(): void
    {
        $this->expectException(FactoryException::class);
        $this->expectExceptionMessage('Unable to create an instance of class App\Domain\Entity\Item: QTI identifier cannot be empty');

        $this->subject->create(
            '',
            'title',
            $this->createMock(Delivery::class)
        );
    }
}
