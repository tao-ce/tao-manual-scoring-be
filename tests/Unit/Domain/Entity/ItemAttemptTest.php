<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Item;
use App\Domain\Entity\ItemAttempt;
use PHPUnit\Framework\TestCase;

final class ItemAttemptTest extends TestCase
{
    private const TAO_DELIVERY_EXECUTION_ID = 'tao-delivery-execution-id';
    private const TAO_TEST_TAKER_ID = 'tao-test-taker-id';
    private const TAO_TEST_TAKER_GROUP_ID = 'group-1';

    private Item $itemMock;
    private ItemAttempt $subject;

    protected function setUp(): void
    {
        $this->itemMock = $this->createMock(Item::class);

        $this->subject = new ItemAttempt(
            self::TAO_DELIVERY_EXECUTION_ID,
            1,
            true,
            self::TAO_TEST_TAKER_ID,
            $this->itemMock
        );
    }

    public function testGetTaoDeliveryExecutionId(): void
    {
        $this->assertSame(self::TAO_DELIVERY_EXECUTION_ID, $this->subject->getTaoDeliveryExecutionId());
    }

    public function testGetTaoTestTakerGroupId(): void
    {
        $this->assertSame(self::TAO_TEST_TAKER_ID, $this->subject->getTaoTestTakerId());
    }

    public function testGetItem(): void
    {
        $this->assertSame($this->itemMock, $this->subject->getItem());
    }

    public function testSetGetTestTakerGroupId(): void
    {
        $this->assertNull($this->subject->getTaoTestTakerGroupId());
        $this->subject->setTaoTestTakerGroupId(self::TAO_TEST_TAKER_GROUP_ID);
        $this->assertSame(self::TAO_TEST_TAKER_GROUP_ID, $this->subject->getTaoTestTakerGroupId());
    }

    public function testGetTestTakerId(): void
    {
        $this->assertSame(self::TAO_TEST_TAKER_ID, $this->subject->getTaoTestTakerId());
    }
}
