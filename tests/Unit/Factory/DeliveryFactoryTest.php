<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory;

use App\Factory\DeliveryFactory;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class DeliveryFactoryTest extends TestCase
{
    private DeliveryFactory $subject;

    protected function setUp(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(0));
        $this->subject = new DeliveryFactory();
    }

    public function testItCanCreateDelivery(): void
    {
        $delivery = $this->subject->create(
            ($taoDeliveryId = 'taoDeliveryId'),
            ($testTitle = 'testTitle'),
            ($testQtiIdentifier = 'testQtiIdentifier'),
            ($receivedAt = time()),
            'tenant-1'
        );

        $this->assertSame($taoDeliveryId, $delivery->getTaoDeliveryId());
        $this->assertSame($testTitle, $delivery->getTestTitle());
        $this->assertSame($testQtiIdentifier, $delivery->getTestQtiIdentifier());
        $this->assertSame($receivedAt, $delivery->getReceivedAt()->getTimestamp());
        $this->assertSame('tenant-1', $delivery->getTenantId());
    }
}
