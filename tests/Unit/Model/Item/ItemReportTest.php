<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Model\Item;

use App\Model\Item\ItemReport;
use PHPUnit\Framework\TestCase;

final class ItemReportTest extends TestCase
{
    public function testAddStatusCountFrom(): void
    {
        $firstItemReport = $this->getFirstItemReport();
        $secondItemReport = $this->getSecondItemReport();

        $newItemReport = $firstItemReport->addStatusCountFrom($secondItemReport);

        self::assertNotSame($firstItemReport, $newItemReport);
        self::assertSame('login', $newItemReport->getLogin());
        self::assertSame('first-name', $newItemReport->getFirstName());
        self::assertSame('last-name', $newItemReport->getLastName());
        self::assertSame('test-id', $newItemReport->getTestId());
        self::assertSame('test-title', $newItemReport->getTestTitle());
        self::assertSame('item-id', $newItemReport->getItemId());
        self::assertSame('item-title', $newItemReport->getItemTitle());
        self::assertSame('role', $newItemReport->getRole());
        self::assertSame(4, $newItemReport->getSubmitted());
        self::assertSame(3, $newItemReport->getScored());
        self::assertSame(1, $newItemReport->getUnscored());
    }

    private function getFirstItemReport(): ItemReport
    {
        return new ItemReport(
            'login',
            'first-name',
            'last-name',
            'test-id',
            'test-title',
            'item-id',
            'item-title',
            'role',
            1,
            2,
            0
        );
    }

    private function getSecondItemReport(): ItemReport
    {
        return new ItemReport(
            'second-login',
            'second-first-name',
            'second-last-name',
            'second-test-id',
            'second-test-title',
            'second-item-id',
            'second-item-title',
            'second-role',
            3,
            1,
            1
        );
    }
}
