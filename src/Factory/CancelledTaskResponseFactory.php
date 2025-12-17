<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Factory;

use App\Domain\Collection\TaskCollection;
use App\Domain\Entity\Task;
use App\Response\CancelledTaskResponse;

class CancelledTaskResponseFactory
{
    public function createResponse(array $cancelledTasks, ?Task $redirectTask): CancelledTaskResponse
    {
        return new CancelledTaskResponse(
            new TaskCollection($cancelledTasks),
            $redirectTask);
    }
}
