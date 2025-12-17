<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class TaskTypeException extends DomainException
{
    public static function empty(): self
    {
        return new self('Task type cannot be empty');
    }

    public static function invalid(string $type): self
    {
        return new self(sprintf('Task type `%s` is invalid', $type));
    }
}
