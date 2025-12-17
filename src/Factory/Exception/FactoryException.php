<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory\Exception;

use InvalidArgumentException;

class FactoryException extends InvalidArgumentException
{
    public static function unableToCreate(
        string $class,
        string $errorMessage
    ): self {
        return new self(
            sprintf(
                'Unable to create an instance of class %s: %s',
                $class,
                $errorMessage
            )
        );
    }
}
