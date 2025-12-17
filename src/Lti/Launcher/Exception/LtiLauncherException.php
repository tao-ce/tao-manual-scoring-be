<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Launcher\Exception;

use RuntimeException;

class LtiLauncherException extends RuntimeException
{
    public static function noPayload(): self
    {
        return new self('No payload');
    }

    public static function unableToCreateSessionToken(): self
    {
        return new self('Unable to create session token');
    }

    public static function fromLaunch(): self
    {
        return new self('Unable to launch');
    }
}
