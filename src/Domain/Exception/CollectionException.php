<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use InvalidArgumentException;

class CollectionException extends InvalidArgumentException
{
    public static function wrongType(
        string $class,
        object $element
    ): CollectionException {
        return new self(
            sprintf(
                'Collection expects all the elements to be instances of "%s" but "%s" was given',
                $class,
                get_class($element)
            )
        );
    }
}
