<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Model\Item;

use App\Model\Item\ItemReport;
use App\Model\Item\ItemReportCollection;
use PHPUnit\Framework\TestCase;

final class ItemReportCollectionTest extends TestCase
{
    public function testDuplicateValues(): void
    {
        $firstItemReportMock = $this->getFirstItemReportMock();
        $secondItemReportMock = $this->getSecondItemReportMock();

        $itemReportCollection = new ItemReportCollection(
            $firstItemReportMock,
            $secondItemReportMock,
            $firstItemReportMock,
            $secondItemReportMock
        );

        self::assertSame(
            [
                ['FIRST-ITEM-ID'],
                ['SECOND-ITEM-ID']
            ],
            $itemReportCollection->toArray()
        );
    }

    private function getFirstItemReportMock(): ItemReport
    {
        $firstItemReportMock = $this->createMock(ItemReport::class);
        $firstItemReportMock->method('getItemId')->willReturn('FIRST-ITEM-ID');
        $firstItemReportMock->method('toArray')->willReturn(['FIRST-ITEM-ID']);
        $firstItemReportMock->method('addStatusCountFrom')->willReturnSelf();

        return $firstItemReportMock;
    }

    private function getSecondItemReportMock(): ItemReport
    {
        $secondItemReportMock = $this->createMock(ItemReport::class);
        $secondItemReportMock->method('getItemId')->willReturn('SECOND-ITEM-ID');
        $secondItemReportMock->method('toArray')->willReturn(['SECOND-ITEM-ID']);
        $secondItemReportMock->method('addStatusCountFrom')->willReturnSelf();

        return $secondItemReportMock;
    }
}
