<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Entity\Task;
use DomainException;

class TaskStatusException extends DomainException
{
    public static function invalidValue(string $status): self
    {
        return new self(
            sprintf(
                '"%s" is not on a list of allowed statuses: (%s)',
                $status,
                implode(', ', Task::getAvailableStatuses())
            )
        );
    }
}
