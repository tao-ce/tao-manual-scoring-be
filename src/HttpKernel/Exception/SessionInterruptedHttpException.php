<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2026 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\HttpKernel\Exception;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SessionInterruptedHttpException extends ConflictHttpException
{
    public function __construct(
        string $message = 'Cannot score delivery executions while the session is interrupted.',
        ?\Throwable $previous = null,
        int $code = 0,
        array $headers = []
    ) {
        parent::__construct($message, $previous, $code, $headers);
    }
}
