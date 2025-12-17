<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Lti\Launcher\Exception;

use App\Lti\Launcher\Exception\LtiLauncherException;
use PHPUnit\Framework\TestCase;

class LtiLauncherExceptionTest extends TestCase
{
    public function testNoPayload(): self
    {
        $this->expectException(LtiLauncherException::class);
        $this->expectExceptionMessage('No payload');

        throw LtiLauncherException::noPayload();
    }

    public function testFromLaunch(): self
    {
        $this->expectException(LtiLauncherException::class);
        $this->expectExceptionMessage('Unable to launch');

        throw LtiLauncherException::fromLaunch();
    }

    public function testUnableToCreateSessionToken(): self
    {
        $this->expectException(LtiLauncherException::class);
        $this->expectExceptionMessage('Unable to create session token');

        throw LtiLauncherException::unableToCreateSessionToken();
    }
}
