<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Exception;

use DomainException;

class TaskLongInterpretationException extends DomainException
{
    public static function empty(string $taskId): self
    {
        return new self('Long interpretation does not exist for task with id: ' . $taskId);
    }
}
