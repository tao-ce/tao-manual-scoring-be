<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Factory\Exception;

use App\Factory\Exception\FactoryException;
use PHPUnit\Framework\TestCase;
use stdClass;

class FactoryExceptionTest extends TestCase
{
    public function testUnableToCreate(): void
    {
        $this->expectException(FactoryException::class);
        $this->expectExceptionMessage('Unable to create an instance of class stdClass: foo');

        throw FactoryException::unableToCreate(stdClass::class, 'foo');
    }
}
