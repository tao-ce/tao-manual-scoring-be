<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\ItemNotFoundException;
use PHPUnit\Framework\TestCase;

class ItemNotFoundExceptionTest extends TestCase
{
    public function testFromFindByTaoId(): void
    {
        $this->expectException(ItemNotFoundException::class);
        $this->expectExceptionMessage('Item with TAO ID "foo" does not exist at tenant "bar"');

        throw ItemNotFoundException::fromFindByTaoId('foo', 'bar');
    }
}
