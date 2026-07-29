<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\Exception;

use InvalidArgumentException;

class TestAttemptCreatorException extends InvalidArgumentException
{
    public static function fromTestQtiIdentifierDoesNotMatch(string $testIdentifier, string $testAttemptIdentifier): self
    {
        return new self(
            sprintf(
                'Received Test Attempt test identifier `%s` does not match expected Test identifier `%s`',
                $testAttemptIdentifier,
                $testIdentifier
            )
        );
    }
}
