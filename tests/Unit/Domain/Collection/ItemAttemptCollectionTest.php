<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Collection;

use App\Domain\Collection\ItemAttemptCollection;
use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\ItemAttempt;
use App\Domain\Exception\CollectionException;
use App\Domain\ValueObject\Id\ItemAttemptId;
use PHPUnit\Framework\TestCase;

final class ItemAttemptCollectionTest extends TestCase
{
    public function testConstructor(): void
    {
        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "App\Domain\Entity\ItemAttempt" but "stdClass" was given');

        new ItemAttemptCollection([$this->createMock(ItemAttempt::class), new \stdClass()]);
    }

    public function testHasTaskAreBookmarkedReturnFalse(): void
    {
        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('hasIsBookmarked')->willReturn(false);

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTasks')->willReturn($taskCollectionMock);

        self::assertFalse((new ItemAttemptCollection([$itemAttemptMock]))->hasTaskAreBookmarked());
    }

    public function testHasTaskAreBookmarkedReturnTrue(): void
    {
        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('hasIsBookmarked')->willReturn(true);

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTasks')->willReturn($taskCollectionMock);

        self::assertTrue((new ItemAttemptCollection([$itemAttemptMock]))->hasTaskAreBookmarked());
    }

    public function testHasTaskAreUnscoredReturnFalse(): void
    {
        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('hasUnscored')->willReturn(false);

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTasks')->willReturn($taskCollectionMock);

        self::assertFalse((new ItemAttemptCollection([$itemAttemptMock]))->hasTaskAreUnscored());
    }

    public function testHasTaskAreUnscoredReturnTrue(): void
    {
        $taskCollectionMock = $this->createMock(TaskCollection::class);
        $taskCollectionMock->method('hasUnscored')->willReturn(true);

        $itemAttemptMock = $this->createMock(ItemAttempt::class);
        $itemAttemptMock->method('getTasks')->willReturn($taskCollectionMock);

        self::assertTrue((new ItemAttemptCollection([$itemAttemptMock]))->hasTaskAreUnscored());
    }

    public function testGetItemAttemptIds(): void
    {
        $firstItemAttemptId = $this->createMock(ItemAttemptId::class);
        $secondItemAttemptId = $this->createMock(ItemAttemptId::class);

        $firstItemAttempt = $this->createMock(ItemAttempt::class);
        $firstItemAttempt->method('getId')->willReturn($firstItemAttemptId);

        $secondItemAttempt = $this->createMock(ItemAttempt::class);
        $secondItemAttempt->method('getId')->willReturn($secondItemAttemptId);

        $itemAttemptCollection = new ItemAttemptCollection(
            [$firstItemAttempt, $secondItemAttempt]
        );

        self::assertSame(
            [$firstItemAttemptId, $secondItemAttemptId],
            $itemAttemptCollection->getItemAttemptIds()
        );
    }

    public function testTestTakerIds(): void
    {
        $firstItemAttempt = $this->createMock(ItemAttempt::class);
        $firstItemAttempt->method('getTestTakerId')->willReturn('1');

        $secondItemAttempt = $this->createMock(ItemAttempt::class);
        $secondItemAttempt->method('getTestTakerId')->willReturn('2');

        $itemAttemptCollection = new ItemAttemptCollection(
            [$firstItemAttempt, $secondItemAttempt]
        );

        self::assertSame(
            ['1','2'],
            $itemAttemptCollection->getTestTakerIds()
        );
    }
}
