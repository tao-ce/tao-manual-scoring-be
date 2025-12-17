<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\Exception;

use Exception;

class TaskTypeMapperException extends Exception
{
    public static function unknownRole(string $role): self
    {
        return new self(sprintf('Unknown role "%s"', $role));
    }
}
