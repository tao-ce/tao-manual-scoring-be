<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Task\Exception;

use Exception;

class CancelledTasksReassignerException extends Exception
{
    public static function fromReassigmentError(string $errorMessage): self
    {
        return new self(sprintf('Failed to reassign cancelled tasks: %s', $errorMessage));
    }
}
