<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Validator\Exception;

use App\Validator\Exception\RequestValidationException;
use PHPUnit\Framework\TestCase;

class RequestValidationExceptionTest extends TestCase
{
    public function testException(): void
    {
        $this->expectException(RequestValidationException::class);
        $this->expectExceptionMessage('foo');

        throw new RequestValidationException('foo');
    }
}
