<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Lti\Redirector\Exception;

use InvalidArgumentException;

final class LtiRedirectorException extends InvalidArgumentException
{
    public static function fromMissingRedirectUrl(): self
    {
        return new self('Missing redirect url');
    }
}
