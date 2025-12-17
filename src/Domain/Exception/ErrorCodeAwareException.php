<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use RuntimeException;
use Throwable;

class ErrorCodeAwareException extends RuntimeException implements ErrorCodeAwareExceptionInterface
{
    private string $errorCode;

    public function __construct(string $errorCode, string $message, Throwable $previous = null, ?int $code = 0)
    {
        $this->errorCode = $errorCode;

        parent::__construct($message, $code, $previous);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
