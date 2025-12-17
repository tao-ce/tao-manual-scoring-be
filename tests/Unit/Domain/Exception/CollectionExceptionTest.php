<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\CollectionException;
use PHPUnit\Framework\TestCase;
use stdClass;

class CollectionExceptionTest extends TestCase
{
    public function testWrongType(): void
    {
        $this->expectException(CollectionException::class);
        $this->expectExceptionMessage('Collection expects all the elements to be instances of "stdClass" but "App\Tests\Unit\Domain\Exception\CollectionExceptionTest" was given');

        throw CollectionException::wrongType(stdClass::class, $this);
    }
}
