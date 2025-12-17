<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Exception;

use App\Domain\Exception\SessionTokenNotFoundException;
use App\Domain\ValueObject\Id\SessionTokenId;
use PHPUnit\Framework\TestCase;

class SessionTokenNotFoundExceptionTest extends TestCase
{
    public function testFromFindById(): void
    {
        $this->expectException(SessionTokenNotFoundException::class);
        $this->expectExceptionMessage('Session Token with ID `foo` does not exist');

        throw SessionTokenNotFoundException::fromFindById(new SessionTokenId('foo'));
    }
}
