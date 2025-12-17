<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Security\Session\Exception;

use Exception;
use Throwable;

class SessionTokenCreatorException extends Exception
{
    public static function fromCreate(Throwable $previous): self
    {
        return new self('Unable to create session token', $previous->getCode(), $previous);
    }
}
