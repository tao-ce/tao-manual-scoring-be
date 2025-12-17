<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\ValueObject\Id;

use App\Domain\ValueObject\Id\EntityId;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class EntityIdTest extends TestCase
{
    public function testJsonSerialize()
    {
        self::assertSame('"testId"', json_encode($this->createId()));
    }

    public function testIsEqual()
    {
        $id1 = $this->createId('sameId');
        $id2 = $this->createId('sameId');

        self::assertTrue($id1->isEqual($id2));
        self::assertTrue($id2->isEqual($id1));
    }

    public function testAsString()
    {
        self::assertSame('testId', $this->createId()->asString());
    }

    public function testCannotCreateEmptyId()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->createId('');
    }

    private function createId(string $name = 'testId')
    {
        return $this->getMockForAbstractClass(EntityId::class, [$name]);
    }
}
