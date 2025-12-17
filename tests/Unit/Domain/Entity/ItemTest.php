<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use DateTime;
use PHPUnit\Framework\TestCase;

final class ItemTest extends TestCase
{
    private Item $subject;
    private string $qtiIdentifier;
    private string $title;
    private string $taoDeliveryId;
    private string $testTitle;
    private string $testQtiIdentifier;
    private DateTime $receivedAt;
    private string $tenantId;
    private ?string $locale;
    private int $orderNumber;
    private string $category = 'main-category';
    private array $discardedCategories = ['d-category1', 'd-category2', 'd-category3'];

    protected function setUp(): void
    {
        $params = [
            $this->qtiIdentifier        = 'qtiIdentifier',
            $this->title                = 'title',
            $this->taoDeliveryId        = 'taoDeliveryId',
            $this->testTitle            = 'testTitle',
            $this->testQtiIdentifier    = 'testQtiIdentifier',
            $this->receivedAt           = new DateTime(),
            $this->tenantId             = 'tenantId',
            $this->locale               = 'locale_1',
            $this->orderNumber          = 1,
        ];

        $this->subject = new Item(...$params);
    }

    public function testGetQtiIdentifier(): void
    {
        $this->assertSame($this->qtiIdentifier, $this->subject->getQtiIdentifier());
    }

    public function testGetTitle(): void
    {
        $this->assertSame($this->title, $this->subject->getTitle());
    }
    public function testGetLocale(): void
    {
        $this->assertSame($this->locale, $this->subject->getLocale());
    }

    public function testGetSetCategories(): void
    {
        $this->assertNull($this->subject->getCategory());
        $this->assertEmpty($this->subject->getDiscardedCategories());

        $this->subject
            ->setCategory($this->category)
            ->setDiscardedCategories($this->discardedCategories);

        $this->assertSame($this->category, $this->subject->getCategory());
        $this->assertSame($this->discardedCategories, $this->subject->getDiscardedCategories());
    }

    public function testTaoGetDeliveryId(): void
    {
        $this->assertSame($this->taoDeliveryId, $this->subject->getTaoDeliveryId());
    }

    public function testGetSetItemAttempts(): void
    {
        $this->assertEmpty($this->subject->getItemAttempts());
        $this->subject->addItemAttempt($itemAttempt1 = $this->createMock(ItemAttempt::class));
        $this->subject->addItemAttempt($itemAttempt2 = $this->createMock(ItemAttempt::class));
        $this->subject->addItemAttempt($itemAttempt3 = $this->createMock(ItemAttempt::class));

        $this->assertSame(3, $this->subject->getItemAttempts()->count());
        $this->assertTrue($this->subject->getItemAttempts()->contains($itemAttempt1));
        $this->assertTrue($this->subject->getItemAttempts()->contains($itemAttempt2));
        $this->assertTrue($this->subject->getItemAttempts()->contains($itemAttempt3));
    }

    public function testGetOrderNumber(): void
    {
        self::assertSame(1, $this->subject->getOrderNumber());

        $this->subject->setOrderNumber(10);

        self::assertSame(10, $this->subject->getOrderNumber());
    }
}
